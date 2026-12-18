<?php
/**
 * Plugin Name: Sabona — характеристики в карточке (разовый)
 * Description: Временный REST sabona-specs/v1 с ключом SEO Agent Bridge: stats (только чтение), export (копия), apply (запись post_content с проверкой md5), finish (сброс кеша), selfdelete. После 20.12.2026 маршруты не регистрируются.
 */

if (!defined("ABSPATH")) {
    exit();
}

final class Sabona_Specs_Fix
{
    const UNTIL = "2026-12-20 23:59:59";
    const MAX = 200;
    // Как extract_specs_from_html() в woocommerce/single-product.php темы.
    const SPEC_RE = "/<p>\\s*<strong>([^:]+):<\\/strong>\\s*([^<]+)<\\/p>/i";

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
        foreach (
            ["stats", "export", "apply", "finish", "selfdelete"]
            as $action
        ) {
            register_rest_route("sabona-specs/v1", "/" . $action, [
                "methods" => "POST",
                "callback" => [__CLASS__, $action],
                "permission_callback" => [
                    "SEO_Agent_Bridge_Auth",
                    "check_permission",
                ],
            ]);
        }
    }

    public static function has_specs($html)
    {
        return (bool) preg_match(
            self::SPEC_RE,
            preg_replace("/\\s+/", " ", (string) $html),
        );
    }

    public static function text($html)
    {
        $t = html_entity_decode(
            strip_tags((string) $html),
            ENT_QUOTES,
            "UTF-8",
        );
        return trim(preg_replace("/\\s+/u", " ", $t));
    }

    /**
     * [группа, что сейчас в тексте товара].
     * Группа: ok — характеристики в тексте; price — они в ACF «цена»; none — нигде.
     * Текст: empty, catalog («Каталог»), desc (= ACF «описание»), other.
     */
    public static function classify($content, $price, $desc)
    {
        if (self::has_specs($content)) {
            return ["ok", ""];
        }
        $t = self::text($content);
        if ($t === "") {
            $now = "empty";
        } elseif (mb_strtolower($t) === "каталог") {
            $now = "catalog";
        } elseif ($t === self::text($desc)) {
            $now = "desc";
        } else {
            $now = "other";
        }
        return [self::has_specs($price) ? "price" : "none", $now];
    }

    private static function meta_sql($key)
    {
        global $wpdb;
        return $wpdb->prepare(
            "(SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = p.ID AND meta_key = %s LIMIT 1)",
            $key,
        );
    }

    /** Только чтение: сколько товаров в каждой группе и список тех, что не ok. */
    public static function stats()
    {
        global $wpdb;
        $rows = $wpdb->get_results(
            "SELECT p.ID, p.post_status, p.post_title, p.post_content, " .
                self::meta_sql("цена") .
                " AS price, " .
                self::meta_sql("описание") .
                " AS descr, " .
                self::meta_sql("артикул") .
                " AS artikul, " .
                self::meta_sql("_sku") .
                " AS sku, " .
                self::meta_sql("guid") .
                " AS guid FROM {$wpdb->posts} p WHERE p.post_type = 'product' AND p.post_status IN ('publish','draft','pending','private')",
            ARRAY_A,
        );
        $count = [];
        $items = [];
        foreach ($rows as $r) {
            [$group, $now] = self::classify(
                $r["post_content"],
                $r["price"],
                $r["descr"],
            );
            $k = $group . ($now !== "" ? ":" . $now : "");
            $count[$k][$r["post_status"]] =
                ($count[$k][$r["post_status"]] ?? 0) + 1;
            if ($group === "ok") {
                continue;
            }
            $items[] = [
                "id" => (int) $r["ID"],
                "status" => $r["post_status"],
                "group" => $group,
                "now" => $now,
                "title" => $r["post_title"],
                "artikul" => (string) $r["artikul"],
                "sku" => (string) $r["sku"],
                "guid" => (string) $r["guid"],
                "md5" => md5($r["post_content"]),
                "text" => mb_substr(self::text($r["post_content"]), 0, 100),
            ];
        }
        return ["total" => count($rows), "count" => $count, "items" => $items];
    }

    /** Копия: текст товара, дата правки, ACF «цена» и «описание». */
    public static function export(WP_REST_Request $r)
    {
        global $wpdb;
        $ids = array_slice(
            array_filter(array_map("intval", (array) $r->get_param("ids"))),
            0,
            self::MAX,
        );
        $out = [];
        foreach ($ids as $id) {
            $p = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT post_type, post_content, post_modified FROM {$wpdb->posts} WHERE ID = %d",
                    $id,
                ),
                ARRAY_A,
            );
            $out[$id] =
                $p && $p["post_type"] === "product"
                    ? [
                        "post_content" => $p["post_content"],
                        "post_modified" => $p["post_modified"],
                        "md5" => md5($p["post_content"]),
                        "цена" => get_post_meta($id, "цена", true),
                        "описание" => get_post_meta($id, "описание", true),
                    ]
                    : null;
        }
        return $out;
    }

    /**
     * items: [{id, md5 текущего текста, content}]. Пишет только если текст не менялся
     * с момента копии. Новый текст — через wp_kses_post и должен содержать характеристики;
     * restore=true — откат из копии как есть.
     */
    public static function apply(WP_REST_Request $r)
    {
        global $wpdb;
        $items = $r->get_param("items");
        if (!is_array($items) || !$items || count($items) > self::MAX) {
            return new WP_Error("bad_items", "items: от 1 до " . self::MAX, [
                "status" => 400,
            ]);
        }
        $restore = (bool) $r->get_param("restore");
        $done = [];
        $bad = [];
        foreach ($items as $it) {
            $it = (array) $it;
            $id = (int) ($it["id"] ?? 0);
            $p = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT post_type, post_content FROM {$wpdb->posts} WHERE ID = %d",
                    $id,
                ),
                ARRAY_A,
            );
            if (!$p || $p["post_type"] !== "product") {
                $bad[$id] = "не товар";
                continue;
            }
            if (md5($p["post_content"]) !== (string) ($it["md5"] ?? "")) {
                $bad[$id] = "текст изменился с момента копии";
                continue;
            }
            $new = (string) ($it["content"] ?? "");
            if (!$restore) {
                $new = wp_kses_post($new);
                if (!self::has_specs($new)) {
                    $bad[$id] = "в новом тексте нет характеристик";
                    continue;
                }
            }
            if (
                $wpdb->update(
                    $wpdb->posts,
                    ["post_content" => $new],
                    ["ID" => $id],
                ) === false
            ) {
                $bad[$id] = "ошибка БД";
                continue;
            }
            clean_post_cache($id);
            $done[$id] = md5($new);
        }
        return ["done" => $done, "bad" => $bad];
    }

    public static function finish()
    {
        if (function_exists("wp_cache_clear_cache")) {
            wp_cache_clear_cache();
            return ["wpsc" => "cleared"];
        }
        return ["wpsc" => "нет WP Super Cache"];
    }

    public static function selfdelete()
    {
        return ["deleted" => @unlink(__FILE__)];
    }
}

Sabona_Specs_Fix::init();
