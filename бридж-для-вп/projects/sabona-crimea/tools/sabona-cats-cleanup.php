<?php
/**
 * Plugin Name: Sabona — чистка дублей категорий июля (разовый)
 * Description: Временный REST: перенос товаров из корневых дублей категорий (WP All Import, 07.2026) в настоящие, перенос «Замков» и «Пакетов для льда» под родителей, удаление пустых дублей. Ключ — как у SEO Agent Bridge. После 20.12.2026 маршруты не регистрируются; файл удаляется запросом selfdelete.
 */

if (!defined("ABSPATH")) {
    exit();
}

final class Sabona_Cats_Cleanup
{
    const UNTIL = "2026-12-20 23:59:59";
    const TAX = "product_cat";
    const MAX = 300;
    /** Дубли июля, которые остаются: переезжают под настоящих родителей. id => [было, стало]. */
    const KEEP = [494 => [476, 449], 498 => [0, 436]];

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
            [
                "scan",
                "move",
                "reparent",
                "setimg",
                "delete",
                "finish",
                "selfdelete",
            ]
            as $action
        ) {
            register_rest_route("sabona-cats/v1", "/" . $action, [
                "methods" => "POST",
                "callback" => [__CLASS__, $action],
                "permission_callback" => [
                    "SEO_Agent_Bridge_Auth",
                    "check_permission",
                ],
            ]);
        }
    }

    /** Дубли, которые удаляем: 472–507 без остающихся, плюс пустая «изделия» 508. */
    public static function dupes()
    {
        $ids = array_merge(range(472, 507), [508]);
        return array_values(array_diff($ids, array_keys(self::KEEP)));
    }

    private static function cats($id)
    {
        $t = wp_get_object_terms($id, self::TAX, ["fields" => "ids"]);
        if (is_wp_error($t)) {
            return [];
        }
        $t = array_map("intval", $t);
        sort($t);
        return $t;
    }

    private static function ints($v)
    {
        $v = array_values(array_unique(array_map("intval", (array) $v)));
        sort($v);
        return $v;
    }

    private static function menu_refs(array $term_ids)
    {
        global $wpdb;
        $term_ids = self::ints($term_ids);
        if (!$term_ids) {
            return [];
        }
        $in = "'" . implode("','", $term_ids) . "'";
        return $wpdb->get_results(
            "SELECT m1.post_id AS item, m1.meta_value AS term FROM {$wpdb->postmeta} m1 JOIN {$wpdb->postmeta} m2 ON m2.post_id = m1.post_id AND m2.meta_key = '_menu_item_object' AND m2.meta_value = '" .
                self::TAX .
                "' WHERE m1.meta_key = '_menu_item_object_id' AND m1.meta_value IN ({$in})",
            ARRAY_A,
        );
    }

    public static function scan(WP_REST_Request $r)
    {
        $terms = self::ints($r->get_param("terms"));
        $ids = get_posts([
            "post_type" => "product",
            "post_status" => [
                "publish",
                "draft",
                "pending",
                "private",
                "future",
                "trash",
            ],
            "posts_per_page" => -1,
            "fields" => "ids",
            "no_found_rows" => true,
            "suppress_filters" => true,
            "tax_query" => [
                [
                    "taxonomy" => self::TAX,
                    "field" => "term_id",
                    "terms" => $terms,
                    "include_children" => false,
                ],
            ],
        ]);
        $products = [];
        foreach ($ids as $id) {
            $products[] = [
                "id" => (int) $id,
                "status" => get_post_status($id),
                "title" => get_the_title($id),
                "sku" => (string) get_post_meta($id, "_sku", true),
                "guid" => (string) get_post_meta($id, "guid", true),
                "artikul" => (string) get_post_meta($id, "артикул", true),
                "cats" => self::cats($id),
                "primary" => (string) get_post_meta(
                    $id,
                    "_yoast_wpseo_primary_product_cat",
                    true,
                ),
            ];
        }
        $info = [];
        foreach ($terms as $t) {
            $term = get_term($t, self::TAX, ARRAY_A);
            $objects = get_objects_in_term($t, self::TAX);
            $info[$t] = [
                "term" => is_wp_error($term) ? null : $term,
                "meta" => get_term_meta($t),
                "objects" => is_wp_error($objects) ? null : count($objects),
                "children" => count((array) get_term_children($t, self::TAX)),
            ];
        }
        return [
            "products" => $products,
            "terms" => $info,
            "menu" => self::menu_refs($terms),
        ];
    }

    /** Самая глубокая категория из цепочки. */
    public static function leaf(array $to)
    {
        $best = 0;
        $depth = -1;
        foreach ($to as $t) {
            $d = count(get_ancestors($t, self::TAX, "taxonomy"));
            if ($d > $depth) {
                $best = (int) $t;
                $depth = $d;
            }
        }
        return $best;
    }

    /** Почему товар переносить нельзя; пустой массив — можно. */
    public static function check_move($id, array $from, array $to)
    {
        $p = get_post($id);
        if (!$p || $p->post_type !== "product") {
            return ["товар не найден"];
        }
        $why = [];
        $now = self::cats($id);
        if ($now !== self::ints($from)) {
            $why[] =
                "категории изменились: сейчас " .
                implode(",", $now) .
                ", в плане " .
                implode(",", self::ints($from));
        }
        if (!$to) {
            $why[] = "пустой список новых категорий";
        }
        if (array_intersect($to, self::dupes())) {
            $why[] = "в новых категориях есть дубль";
        }
        foreach ($to as $t) {
            $term = get_term($t, self::TAX);
            if (!$term || is_wp_error($term)) {
                $why[] = "категории " . $t . " нет";
                continue;
            }
            foreach (get_ancestors($t, self::TAX, "taxonomy") as $a) {
                if (!in_array((int) $a, $to, true)) {
                    $why[] = "у " . $t . " не хватает предка " . $a;
                }
            }
        }
        return $why;
    }

    public static function move(WP_REST_Request $r)
    {
        $items = (array) $r->get_param("items");
        if (!$items || count($items) > self::MAX) {
            return new WP_Error("bad_items", "items: от 1 до " . self::MAX, [
                "status" => 400,
            ]);
        }
        if (function_exists("set_time_limit")) {
            @set_time_limit(0);
        }
        $done = [];
        $bad = [];
        wp_defer_term_counting(true);
        foreach ($items as $it) {
            $it = (array) $it;
            $id = (int) ($it["id"] ?? 0);
            $to = self::ints($it["to"] ?? []);
            $why = self::check_move($id, (array) ($it["from"] ?? []), $to);
            if ($why) {
                $bad[$id] = $why;
                continue;
            }
            $res = wp_set_object_terms($id, $to, self::TAX, false);
            if (is_wp_error($res)) {
                $bad[$id] = [$res->get_error_message()];
                continue;
            }
            // Основная категория Yoast (хлебные крошки) не должна указывать на удаляемый дубль.
            $primary = (int) get_post_meta(
                $id,
                "_yoast_wpseo_primary_product_cat",
                true,
            );
            if ($primary && in_array($primary, self::dupes(), true)) {
                update_post_meta(
                    $id,
                    "_yoast_wpseo_primary_product_cat",
                    (string) self::leaf($to),
                );
            }
            clean_post_cache($id);
            if (function_exists("wc_delete_product_transients")) {
                wc_delete_product_transients($id);
            }
            $done[$id] = self::cats($id);
        }
        wp_defer_term_counting(false);
        return ["moved" => $done, "bad" => $bad];
    }

    /** «Замки» под 449, «Пакеты для льда» под 436; slug не меняем — старые адреса продолжают открываться. */
    public static function reparent(WP_REST_Request $r)
    {
        $id = (int) $r->get_param("id");
        if (!isset(self::KEEP[$id])) {
            return new WP_Error(
                "bad_id",
                "переносить можно только " .
                    implode(", ", array_keys(self::KEEP)),
                ["status" => 400],
            );
        }
        [$was, $will] = self::KEEP[$id];
        $term = get_term($id, self::TAX);
        $parent = get_term($will, self::TAX);
        if (!$term || is_wp_error($term) || !$parent || is_wp_error($parent)) {
            return new WP_Error("no_term", "категории нет", ["status" => 404]);
        }
        if ((int) $term->parent === $will) {
            return ["id" => $id, "parent" => $will, "note" => "уже перенесена"];
        }
        if ((int) $term->parent !== $was) {
            return new WP_Error(
                "parent_changed",
                "родитель сейчас " . $term->parent . ", ожидался " . $was,
                ["status" => 409],
            );
        }
        $res = wp_update_term($id, self::TAX, ["parent" => $will]);
        if (is_wp_error($res)) {
            return $res;
        }
        clean_term_cache($id, self::TAX);
        $term = get_term($id, self::TAX);
        return [
            "id" => $id,
            "parent" => (int) $term->parent,
            "slug" => $term->slug,
            "link" => get_term_link($term),
        ];
    }

    public static function delete(WP_REST_Request $r)
    {
        $res = [];
        foreach (self::ints($r->get_param("ids")) as $id) {
            $why = [];
            if (!in_array($id, self::dupes(), true)) {
                $why[] = "не в списке дублей";
            }
            $term = get_term($id, self::TAX);
            if (!$term || is_wp_error($term)) {
                $res[$id] = ["error" => ["категории нет"]];
                continue;
            }
            $objects = get_objects_in_term($id, self::TAX);
            if (is_wp_error($objects) || $objects) {
                $why[] =
                    "в категории есть записи: " .
                    (is_wp_error($objects) ? "ошибка" : count($objects));
            }
            if (get_term_children($id, self::TAX)) {
                $why[] = "есть подкатегории";
            }
            if (self::menu_refs([$id])) {
                $why[] = "есть пункты меню";
            }
            if ((int) get_option("default_product_cat") === $id) {
                $why[] = "категория по умолчанию";
            }
            if ($why) {
                $res[$id] = ["error" => $why];
                continue;
            }
            $ok = wp_delete_term($id, self::TAX);
            $res[$id] = is_wp_error($ok)
                ? ["error" => [$ok->get_error_message()]]
                : ["deleted" => (bool) $ok];
        }
        return $res;
    }

    /** Картинка дубля (ACF «изображение_категории») → настоящей категории, если у неё своей нет. */
    public static function setimg(WP_REST_Request $r)
    {
        $res = [];
        foreach ((array) $r->get_param("items") as $it) {
            $it = (array) $it;
            $from = (int) ($it["from"] ?? 0);
            $to = (int) ($it["to"] ?? 0);
            $img = (string) get_term_meta($from, "изображение_категории", true);
            $key = (string) get_term_meta(
                $from,
                "_изображение_категории",
                true,
            );
            $have = (string) get_term_meta($to, "изображение_категории", true);
            $term = get_term($to, self::TAX);
            if (!in_array($from, self::dupes(), true)) {
                $res[$from] = "не дубль";
            } elseif (
                !$term ||
                is_wp_error($term) ||
                in_array($to, self::dupes(), true)
            ) {
                $res[$from] = "цель " . $to . " не подходит";
            } elseif ($img === "" || $img === "0") {
                $res[$from] = "у дубля нет картинки";
            } elseif ($have !== "" && $have !== "0") {
                $res[$from] = "у " . $to . " уже есть картинка " . $have;
            } else {
                update_term_meta($to, "изображение_категории", $img);
                if ($key !== "") {
                    update_term_meta($to, "_изображение_категории", $key);
                }
                $res[$from] = "картинка " . $img . " → " . $to;
            }
        }
        return $res;
    }

    public static function finish()
    {
        $out = [];
        $tt = get_terms([
            "taxonomy" => self::TAX,
            "hide_empty" => false,
            "fields" => "tt_ids",
        ]);
        if (!is_wp_error($tt)) {
            wp_update_term_count_now($tt, self::TAX);
        }
        if (function_exists("wc_recount_all_terms")) {
            wc_recount_all_terms();
            $out["wc_recount"] = true;
        }
        if (function_exists("wc_delete_product_transients")) {
            wc_delete_product_transients();
        }
        if (function_exists("wp_cache_clear_cache")) {
            wp_cache_clear_cache();
            $out["wpsc"] = "cleared";
        }
        return $out;
    }

    public static function selfdelete()
    {
        return ["deleted" => @unlink(__FILE__)];
    }
}

Sabona_Cats_Cleanup::init();
