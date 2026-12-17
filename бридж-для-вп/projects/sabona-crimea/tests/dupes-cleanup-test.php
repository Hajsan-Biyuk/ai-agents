<?php
// php tests/dupes-cleanup-test.php — проверки разового mu-плагина чистки дублей.
define("ABSPATH", "/");
function add_action() {}
function maybe_unserialize($v)
{
    return is_string($v) && ($u = @unserialize($v)) !== false ? $u : $v;
}
function get_post($id)
{
    return isset($GLOBALS["posts"][$id])
        ? (object) ($GLOBALS["posts"][$id] + ["ID" => $id])
        : null;
}
function get_post_meta($id, $k, $single = true)
{
    return $GLOBALS["meta"][$id][$k] ?? "";
}
function wp_get_post_terms($id)
{
    return $GLOBALS["cats"][$id] ?? [];
}
function is_wp_error($x)
{
    return false;
}
class FakeDb
{
    public $prefix = "wp_",
        $comments = "wp_comments",
        $posts = "wp_posts",
        $postmeta = "wp_postmeta",
        $usermeta = "wp_usermeta";
    public function get_results($sql)
    {
        return strpos($sql, "order_itemmeta") !== false
            ? [(object) ["id" => "200", "n" => "1"]]
            : [];
    }
    public function get_col($sql)
    {
        return strpos($sql, "_upsell_ids") !== false
            ? [serialize([300])]
            : [serialize(["cart" => [["product_id" => 301]]])];
    }
    public function prepare($q, $a)
    {
        return $q;
    }
    public function esc_like($s)
    {
        return $s;
    }
}
$wpdb = new FakeDb();
require __DIR__ . "/../tools/sabona-dupes-cleanup.php";
$C = "Sabona_Dupes_Cleanup";
$ok = 0;
$eq = function ($got, $want, $name) use (&$ok) {
    if ($got !== $want) {
        fwrite(
            STDERR,
            "FAIL $name\n got:  " .
                var_export($got, true) .
                "\n want: " .
                var_export($want, true) .
                "\n",
        );
        exit(1);
    }
    $ok++;
};
$dupe = [
    "post_type" => "product",
    "post_status" => "publish",
    "post_date" => "2026-11-27 08:30:00",
    "post_modified" => "2026-11-27 08:30:00",
];
$orig = [
    "post_type" => "product",
    "post_status" => "publish",
    "post_date" => "2026-04-13 10:00:00",
    "post_modified" => "2026-07-24 10:00:00",
];
$GLOBALS["posts"] = [
    100 => $dupe,
    1 => $orig,
    101 => ["post_modified" => "2026-12-01 10:00:00"] + $dupe,
    2 => ["post_status" => "draft"] + $orig,
    102 => ["post_status" => "trash"] + $dupe,
    103 => $dupe,
    3 => $orig,
];
$GLOBALS["meta"] = [
    100 => ["_sabona_pb_import" => "1", "_sku" => "2194"],
    101 => ["_sabona_pb_import" => "1", "_sku" => "2194"],
    1 => ["_sku" => "00000002194", "guid" => "00000002194_provider"],
    2 => ["_sku" => "00000002194"],
    103 => ["_sabona_pb_import" => "1", "_sku" => "УС-1"],
    3 => ["_sku" => "b16b7cf51193", "guid" => "G-1"],
];
$z = [
    "dupe" => 100,
    "orig" => 1,
    "raw" => "00000002194",
    "kind" => "zeros",
    "guid" => "",
];
$eq($C::verify($z, []), [], "good zeros pair");
$eq(
    $C::verify(["raw" => "00000002195"] + $z, []),
    [
        "артикулы не сходятся: оригинал «00000002194», дубль «2194», файл «00000002195»",
    ],
    "raw mismatch",
);
$eq(
    $C::verify(["raw" => "2194"] + $z, []) !== [],
    true,
    "raw without zeros refused",
);
$eq(
    $C::verify(["dupe" => 101] + $z, []),
    ["дубль менялся после 27.11: 2026-12-01 10:00:00"],
    "touched dupe refused",
);
$eq(
    $C::verify(["orig" => 2] + $z, []),
    ["оригинал не опубликован: draft"],
    "draft original refused",
);
$eq($C::verify(["dupe" => 102] + $z, []), ["уже в корзине"], "already trashed");
$eq(
    $C::verify(["orig" => 100] + $z, []) !== [],
    true,
    "dupe as original refused",
);
$eq($C::verify($z, ["заказы" => 1]), ["заказы: 1"], "refs block");
$g = [
    "dupe" => 103,
    "orig" => 3,
    "raw" => "УС-1",
    "kind" => "guid",
    "guid" => "G-1",
];
$eq($C::verify($g, []), [], "good guid pair");
$eq(
    $C::verify(["guid" => "G-2"] + $g, []),
    ["GUID оригинала «G-1» ≠ файл «G-2»"],
    "guid mismatch",
);
$eq(
    $C::verify(["kind" => "x"] + $g, []),
    ["неизвестный тип пары"],
    "unknown kind",
);
$eq(
    $C::refs([200, 300, 301, 302]),
    [
        200 => ["заказы" => 1],
        300 => ["апсейлы" => 1],
        301 => ["корзины" => 1],
        302 => [],
    ],
    "refs collected",
);
// оборванное сохранение 27.11: ни SKU, ни метки, ни категорий
$GLOBALS["posts"][104] = ["post_title" => "Крышка 1005/1 27023"] + $dupe;
$GLOBALS["posts"][4] = $orig;
$GLOBALS["meta"][4] = ["_sku" => "00000027023"];
$b = [
    "dupe" => 104,
    "orig" => 4,
    "raw" => "00000027023",
    "kind" => "broken",
    "guid" => "",
];
$eq($C::verify($b, []), [], "broken dupe accepted");
$GLOBALS["cats"][104] = [409];
$eq(count($C::verify($b, [])), 1, "broken with category refused");
$GLOBALS["cats"][104] = [];
$GLOBALS["posts"][104]["post_title"] = "Крышка 1005/1";
$eq(count($C::verify($b, [])), 1, "broken without sku suffix refused");
$eq(
    count($C::verify(["dupe" => 100] + $b, [])),
    1,
    "normal dupe is not broken",
);
echo "ok $ok\n";
