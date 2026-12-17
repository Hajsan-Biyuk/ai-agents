<?php
/**
 * Plugin Name: Sabona — чистка дублей 27.11 (разовый)
 * Description: Временный REST: проверка, копия и перенос в корзину дублей товаров от 27.11.2026 (форма «А» импорта ПБ). Ключ — как у SEO Agent Bridge. После 19.12.2026 маршруты не регистрируются; файл удаляется запросом selfdelete.
 */

if (!defined("ABSPATH")) {
    exit();
}

final class Sabona_Dupes_Cleanup
{
    const DAY = "2026-11-27";
    const UNTIL = "2026-12-19 23:59:59";
    const MAX = 300;
    const DEFAULT_CAT = 409;

    private static $linked = null;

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
            ["check", "export", "trash", "setcat", "finish", "selfdelete"]
            as $action
        ) {
            register_rest_route("sabona-cleanup/v1", "/" . $action, [
                "methods" => "POST",
                "callback" => [__CLASS__, $action],
                "permission_callback" => [
                    "SEO_Agent_Bridge_Auth",
                    "check_permission",
                ],
            ]);
        }
    }

    private static function pairs(WP_REST_Request $r)
    {
        $pairs = $r->get_param("pairs");
        if (!is_array($pairs) || !$pairs || count($pairs) > self::MAX) {
            return new WP_Error("bad_pairs", "pairs: от 1 до " . self::MAX, [
                "status" => 400,
            ]);
        }
        $out = [];
        foreach ($pairs as $q) {
            $q = (array) $q;
            $out[] = [
                "dupe" => (int) ($q["dupe"] ?? 0),
                "orig" => (int) ($q["orig"] ?? 0),
                "raw" => (string) ($q["raw"] ?? ""),
                "kind" => (string) ($q["kind"] ?? ""),
                "guid" => (string) ($q["guid"] ?? ""),
            ];
        }
        return $out;
    }

    /** Что ссылается на товары: заказы, отзывы, дочерние записи, меню, избранное, апсейлы, сохранённые корзины. */
    public static function refs(array $ids)
    {
        global $wpdb;
        $ids = array_values(array_filter(array_map("intval", $ids)));
        $out = array_fill_keys($ids, []);
        if (!$ids) {
            return $out;
        }
        $in = implode(",", $ids);
        $in_str = "'" . implode("','", $ids) . "'";
        $add = function ($rows, $label) use (&$out) {
            foreach ((array) $rows as $row) {
                $id = (int) $row->id;
                if (isset($out[$id]) && (int) $row->n > 0) {
                    $out[$id][$label] = (int) $row->n;
                }
            }
        };
        $items = $wpdb->prefix . "woocommerce_order_itemmeta";
        $add(
            $wpdb->get_results(
                "SELECT meta_value AS id, COUNT(*) AS n FROM {$items} WHERE meta_key IN ('_product_id','_variation_id') AND meta_value IN ({$in_str}) GROUP BY meta_value",
            ),
            "заказы",
        );
        $add(
            $wpdb->get_results(
                "SELECT comment_post_ID AS id, COUNT(*) AS n FROM {$wpdb->comments} WHERE comment_post_ID IN ({$in}) GROUP BY comment_post_ID",
            ),
            "отзывы",
        );
        $add(
            $wpdb->get_results(
                "SELECT post_parent AS id, COUNT(*) AS n FROM {$wpdb->posts} WHERE post_parent IN ({$in}) GROUP BY post_parent",
            ),
            "дочерние записи",
        );
        $add(
            $wpdb->get_results(
                "SELECT meta_value AS id, COUNT(*) AS n FROM {$wpdb->postmeta} WHERE meta_key = '_menu_item_object_id' AND meta_value IN ({$in_str}) GROUP BY meta_value",
            ),
            "пункты меню",
        );
        $add(
            $wpdb->get_results(
                "SELECT post_id AS id, meta_value AS n FROM {$wpdb->postmeta} WHERE meta_key = 'simplefavorites_count' AND post_id IN ({$in})",
            ),
            "в избранном",
        );

        if (self::$linked === null) {
            self::$linked = ["апсейлы" => [], "корзины" => []];
            foreach (
                (array) $wpdb->get_col(
                    "SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key IN ('_upsell_ids','_crosssell_ids','_children') AND meta_value NOT IN ('', 'a:0:{}')",
                )
                as $v
            ) {
                foreach ((array) maybe_unserialize($v) as $x) {
                    $x = (int) $x;
                    self::$linked["апсейлы"][$x] =
                        (self::$linked["апсейлы"][$x] ?? 0) + 1;
                }
            }
            $carts = $wpdb->get_col(
                $wpdb->prepare(
                    "SELECT meta_value FROM {$wpdb->usermeta} WHERE meta_key LIKE %s",
                    $wpdb->esc_like("_woocommerce_persistent_cart_") . "%",
                ),
            );
            foreach ((array) $carts as $v) {
                $cart = maybe_unserialize($v);
                foreach (
                    (array) (is_array($cart) ? $cart["cart"] ?? [] : [])
                    as $line
                ) {
                    foreach (["product_id", "variation_id"] as $k) {
                        $x = (int) (is_array($line) ? $line[$k] ?? 0 : 0);
                        if ($x) {
                            self::$linked["корзины"][$x] =
                                (self::$linked["корзины"][$x] ?? 0) + 1;
                        }
                    }
                }
            }
        }
        foreach (self::$linked as $label => $map) {
            foreach ($ids as $id) {
                if (!empty($map[$id])) {
                    $out[$id][$label] = $map[$id];
                }
            }
        }
        return $out;
    }

    /** Почему дубль трогать нельзя; пустой массив — можно в корзину. */
    public static function verify(array $q, array $refs)
    {
        $d = get_post($q["dupe"]);
        $o = get_post($q["orig"]);
        if (!$d || $d->post_type !== "product") {
            return ["дубль не найден"];
        }
        if ($d->post_status === "trash") {
            return ["уже в корзине"];
        }
        if (!$o || $o->post_type !== "product") {
            return ["оригинал не найден"];
        }
        $why = [];
        if (strpos($d->post_date, self::DAY) !== 0) {
            $why[] = "дубль создан не 27.11";
        }
        if (strpos($d->post_modified, self::DAY) !== 0) {
            $why[] = "дубль менялся после 27.11: " . $d->post_modified;
        }
        if (
            $q["kind"] !== "broken" &&
            get_post_meta($d->ID, "_sabona_pb_import", true) !== "1"
        ) {
            $why[] = "у дубля нет метки формы «А»";
        }
        if (get_post_meta($d->ID, "_sabona_legacy_import", true) === "1") {
            $why[] = "дубль обновлялся формой «Б»";
        }
        if ($o->post_status !== "publish") {
            $why[] = "оригинал не опубликован: " . $o->post_status;
        }
        if (strcmp($o->post_date, self::DAY) >= 0) {
            $why[] = "оригинал не старше 27.11";
        }
        if (get_post_meta($o->ID, "_sabona_pb_import", true) === "1") {
            $why[] = "оригинал тоже создан формой «А»";
        }
        $dsku = (string) get_post_meta($d->ID, "_sku", true);
        $osku = (string) get_post_meta($o->ID, "_sku", true);
        if ($q["kind"] === "zeros") {
            if (
                !ctype_digit($q["raw"]) ||
                $osku !== $q["raw"] ||
                ltrim($q["raw"], "0") !== $dsku ||
                $dsku === $osku
            ) {
                $why[] = "артикулы не сходятся: оригинал «{$osku}», дубль «{$dsku}», файл «{$q["raw"]}»";
            }
        } elseif ($q["kind"] === "guid") {
            $og = (string) get_post_meta($o->ID, "guid", true);
            if ($q["guid"] === "" || $og !== $q["guid"]) {
                $why[] = "GUID оригинала «{$og}» ≠ файл «{$q["guid"]}»";
            }
            if ($q["raw"] === "" || $dsku !== $q["raw"]) {
                $why[] = "артикул дубля «{$dsku}» ≠ файл «{$q["raw"]}»";
            }
        } elseif ($q["kind"] === "broken") {
            // 27.11 сохранение оборвалось: нет ни SKU, ни метки, ни категорий; в названии — артикул без нулей.
            $suffix = " " . ltrim($q["raw"], "0");
            if (
                !ctype_digit($q["raw"]) ||
                $osku !== $q["raw"] ||
                $dsku !== "" ||
                get_post_meta($d->ID, "_sabona_pb_import", true) !== "" ||
                self::cats($d->ID) ||
                substr($d->post_title, -strlen($suffix)) !== $suffix
            ) {
                $why[] = "не похоже на оборванный дубль: оригинал «{$osku}», дубль «{$dsku}», файл «{$q["raw"]}»";
            }
        } else {
            $why[] = "неизвестный тип пары";
        }
        foreach ($refs as $label => $n) {
            $why[] = $label . ": " . $n;
        }
        return $why;
    }

    private static function cats($id)
    {
        $t = wp_get_post_terms($id, "product_cat", ["fields" => "ids"]);
        return is_wp_error($t) ? [] : array_map("intval", $t);
    }

    public static function check(WP_REST_Request $r)
    {
        $pairs = self::pairs($r);
        if (is_wp_error($pairs)) {
            return $pairs;
        }
        $refs = self::refs(array_column($pairs, "dupe"));
        $ok = [];
        $bad = [];
        $orig_cats = [];
        foreach ($pairs as $q) {
            $why = self::verify($q, $refs[$q["dupe"]] ?? []);
            if ($why) {
                $bad[$q["dupe"]] = $why;
            } else {
                $ok[] = $q["dupe"];
            }
            $orig_cats[$q["orig"]] = self::cats($q["orig"]);
        }
        return ["ok" => $ok, "bad" => $bad, "orig_cats" => $orig_cats];
    }

    public static function export(WP_REST_Request $r)
    {
        $ids = array_slice(
            array_map("intval", (array) $r->get_param("ids")),
            0,
            self::MAX,
        );
        $out = [];
        foreach ($ids as $id) {
            $p = get_post($id, ARRAY_A);
            if (!$p || $p["post_type"] !== "product") {
                $out[$id] = null;
                continue;
            }
            $terms = [];
            foreach (get_object_taxonomies("product") as $tax) {
                $t = wp_get_object_terms($id, $tax, ["fields" => "ids"]);
                if (!is_wp_error($t) && $t) {
                    $terms[$tax] = array_map("intval", $t);
                }
            }
            $out[$id] = [
                "post" => $p,
                "meta" => get_post_meta($id),
                "terms" => $terms,
            ];
        }
        return $out;
    }

    public static function trash(WP_REST_Request $r)
    {
        $pairs = self::pairs($r);
        if (is_wp_error($pairs)) {
            return $pairs;
        }
        if (function_exists("set_time_limit")) {
            @set_time_limit(0);
        }
        $refs = self::refs(array_column($pairs, "dupe"));
        $done = [];
        $bad = [];
        wp_defer_term_counting(true);
        foreach ($pairs as $q) {
            $why = self::verify($q, $refs[$q["dupe"]] ?? []);
            if ($why) {
                $bad[$q["dupe"]] = $why;
                continue;
            }
            if (wp_trash_post($q["dupe"])) {
                $done[] = $q["dupe"];
            } else {
                $bad[$q["dupe"]] = ["wp_trash_post не сработал"];
            }
        }
        wp_defer_term_counting(false);
        return ["trashed" => $done, "bad" => $bad];
    }

    /** Новые товары 27.11 из «Горшков» в категорию по разделу файла. */
    public static function setcat(WP_REST_Request $r)
    {
        $res = [];
        foreach (array_slice((array) $r->get_param("items"), 0, 10) as $it) {
            $it = (array) $it;
            $id = (int) ($it["id"] ?? 0);
            $term = (int) ($it["term"] ?? 0);
            $sku = (string) ($it["sku"] ?? "");
            $p = get_post($id);
            $t = get_term($term, "product_cat");
            $why = [];
            if (
                !$p ||
                $p->post_type !== "product" ||
                $p->post_status === "trash"
            ) {
                $why[] = "товар не найден";
            } elseif (
                strpos($p->post_date, self::DAY) !== 0 ||
                get_post_meta($id, "_sabona_pb_import", true) !== "1"
            ) {
                $why[] = "не из загрузки 27.11";
            } elseif ((string) get_post_meta($id, "_sku", true) !== $sku) {
                $why[] = "артикул не совпал";
            } elseif (self::cats($id) !== [self::DEFAULT_CAT]) {
                $why[] =
                    "категория уже не " .
                    self::DEFAULT_CAT .
                    ": " .
                    implode(",", self::cats($id));
            }
            if (!$t || is_wp_error($t)) {
                $why[] = "категории " . $term . " нет";
            }
            if ($why) {
                $res[$id] = ["error" => $why];
                continue;
            }
            $product = wc_get_product($id);
            $product->set_category_ids([$term]);
            $product->save();
            $res[$id] = ["cats" => self::cats($id)];
        }
        return $res;
    }

    /** Пересчёт счётчиков категорий, сброс кеша WooCommerce и WP Super Cache. */
    public static function finish()
    {
        $out = [];
        $tt = get_terms([
            "taxonomy" => "product_cat",
            "hide_empty" => false,
            "fields" => "tt_ids",
        ]);
        if (!is_wp_error($tt)) {
            wp_update_term_count_now($tt, "product_cat");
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
        $t = get_term(self::DEFAULT_CAT, "product_cat");
        $out["cat_" . self::DEFAULT_CAT] =
            $t && !is_wp_error($t) ? (int) $t->count : null;
        return $out;
    }

    public static function selfdelete()
    {
        return ["deleted" => @unlink(__FILE__)];
    }
}

Sabona_Dupes_Cleanup::init();
