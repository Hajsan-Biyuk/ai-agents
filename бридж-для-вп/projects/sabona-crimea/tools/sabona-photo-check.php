<?php
/**
 * Plugin Name: Sabona — проверка фото товаров (разовый, только чтение)
 * Description: Временный REST sabona-photo/v1 с ключом SEO Agent Bridge: scan — сверяет ACF «ссылка_на_изображения» всех товаров со списком файлов uploads/wpallimport/files (без записи), find — ищет файлы с заданными именами по всей uploads (без записи), selfdelete. После 20.12.2026 маршруты не регистрируются.
 */

if (!defined("ABSPATH")) {
    exit();
}

final class Sabona_Photo_Check
{
    const UNTIL = "2026-12-20 23:59:59";

    public static function init()
    {
        add_action("rest_api_init", [__CLASS__, "routes"]);
    }

    public static function routes()
    {
        if (
            current_time("mysql") > self::UNTIL ||
            !class_exists("SEO_Agent_Bridge_Auth")
        ) {
            return;
        }
        foreach (["scan", "find", "selfdelete"] as $action) {
            register_rest_route("sabona-photo/v1", "/" . $action, [
                "methods" => "POST",
                "callback" => [__CLASS__, $action],
                "permission_callback" => [
                    "SEO_Agent_Bridge_Auth",
                    "check_permission",
                ],
            ]);
        }
    }

    /** Имена файлов из поля — так же, как их режет тема (explode «,» + убрать пробелы). */
    public static function names($field)
    {
        $out = [];
        foreach (explode(",", (string) $field) as $v) {
            $v = str_replace(" ", "", $v);
            if ($v !== "") {
                $out[] = $v;
            }
        }
        return $out;
    }

    /** Индексы папки: точное имя, без регистра, имя без расширения. */
    public static function index(array $files)
    {
        $exact = $lower = $stem = [];
        foreach ($files as $f) {
            $exact[$f] = true;
            $lower[mb_strtolower($f)] = $f;
            $stem[mb_strtolower(pathinfo($f, PATHINFO_FILENAME))][] = $f;
        }
        return [$exact, $lower, $stem];
    }

    /** Файл есть — "", иначе похожий файл в папке (другой регистр/расширение) или "-". */
    public static function check($name, array $idx)
    {
        [$exact, $lower, $stem] = $idx;
        if (isset($exact[$name])) {
            return "";
        }
        $lc = mb_strtolower($name);
        if (isset($lower[$lc])) {
            return $lower[$lc];
        }
        $s = mb_strtolower(pathinfo($name, PATHINFO_FILENAME));
        return isset($stem[$s]) ? implode(",", $stem[$s]) : "-";
    }

    public static function scan()
    {
        global $wpdb;
        $dir = WP_CONTENT_DIR . "/uploads/wpallimport/files";
        $files = array_values(array_diff((array) scandir($dir), [".", ".."]));
        $idx = self::index($files);
        $rows = $wpdb->get_results(
            "SELECT p.ID id, p.post_status st, p.post_title t,
                (SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = p.ID AND meta_key = 'ссылка_на_изображения' LIMIT 1) f,
                (SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = p.ID AND meta_key = 'артикул' LIMIT 1) a,
                (SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = p.ID AND meta_key = '_thumbnail_id' LIMIT 1) th
            FROM {$wpdb->posts} p
            WHERE p.post_type = 'product' AND p.post_status IN ('publish','draft','pending','private')",
        );
        $sum = [
            "files_in_dir" => count($files),
            "products" => count($rows),
            "no_field" => 0,
            "no_field_no_thumb" => 0,
            "first_missing" => 0,
            "first_similar" => 0,
            "other_missing" => 0,
        ];
        $items = [];
        foreach ($rows as $r) {
            $names = self::names($r->f);
            if (!$names) {
                $sum["no_field"]++;
                if (!$r->th) {
                    $sum["no_field_no_thumb"]++;
                    $items[] = [
                        $r->id,
                        $r->st,
                        "no_photo",
                        "",
                        "",
                        $r->a,
                        $r->t,
                    ];
                }
                continue;
            }
            foreach ($names as $i => $n) {
                $c = self::check($n, $idx);
                if ($c === "") {
                    continue;
                }
                if ($i === 0) {
                    $sum["first_missing"]++;
                    $sum["first_similar"] += $c !== "-" ? 1 : 0;
                } else {
                    $sum["other_missing"]++;
                }
                $items[] = [
                    $r->id,
                    $r->st,
                    $i === 0 ? "first" : "other",
                    $n,
                    $c,
                    $r->a,
                    $r->t,
                ];
            }
        }
        return ["sum" => $sum, "items" => $items];
    }

    /** Ключ сравнения: имя без расширения, без регистра. */
    public static function stem($name)
    {
        return mb_strtolower(pathinfo((string) $name, PATHINFO_FILENAME));
    }

    /** find {names: [...]} — где в uploads лежат файлы с такими именами (без регистра и расширения) + архивы. */
    public static function find(WP_REST_Request $r)
    {
        @set_time_limit(240);
        $want = [];
        foreach ((array) $r->get_param("names") as $n) {
            $s = self::stem($n);
            if ($s !== "") {
                $want[$s] = (string) $n;
            }
        }
        $base = WP_CONTENT_DIR . "/uploads";
        $found = $archives = [];
        $seen = 0;
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(
                $base,
                FilesystemIterator::SKIP_DOTS,
            ),
            RecursiveIteratorIterator::LEAVES_ONLY,
            RecursiveIteratorIterator::CATCH_GET_CHILD,
        );
        foreach ($it as $f) {
            $seen++;
            $name = $f->getFilename();
            $rel = substr($f->getPathname(), strlen($base) + 1);
            if (preg_match('~\.(zip|rar|7z|tar|gz)$~i', $name)) {
                $archives[] = [$rel, $f->getSize()];
            }
            $s = self::stem($name);
            if (isset($want[$s])) {
                $found[$want[$s]][] = [$rel, $f->getSize()];
            }
        }
        return [
            "files_seen" => $seen,
            "asked" => count($want),
            "found" => $found,
            "archives" => $archives,
        ];
    }

    public static function selfdelete()
    {
        return ["deleted" => @unlink(__FILE__)];
    }
}

Sabona_Photo_Check::init();
