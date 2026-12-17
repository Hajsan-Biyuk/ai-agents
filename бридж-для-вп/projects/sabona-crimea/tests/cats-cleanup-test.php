<?php
// php tests/cats-cleanup-test.php — проверки разового mu-плагина чистки дублей категорий.
define("ABSPATH", "/");
function add_action() {}
function is_wp_error($x)
{
    return $x instanceof WP_Error;
}
class WP_Error {}
// дерево: 443 → 449 → 494 (после переноса), 411 → 412 → 413, 472 — дубль
$GLOBALS["parents"] = [
    443 => 0,
    449 => 443,
    494 => 449,
    411 => 0,
    412 => 411,
    413 => 412,
    472 => 0,
    473 => 472,
];
function get_term($id)
{
    return isset($GLOBALS["parents"][$id])
        ? (object) ["term_id" => $id, "parent" => $GLOBALS["parents"][$id]]
        : null;
}
function get_ancestors($id)
{
    $o = [];
    while (!empty($GLOBALS["parents"][$id])) {
        $id = $GLOBALS["parents"][$id];
        $o[] = $id;
    }
    return $o;
}
function get_post($id)
{
    return isset($GLOBALS["pc"][$id])
        ? (object) ["ID" => $id, "post_type" => "product"]
        : null;
}
function wp_get_object_terms($id)
{
    return $GLOBALS["pc"][$id];
}
require __DIR__ . "/../tools/sabona-cats-cleanup.php";
$C = "Sabona_Cats_Cleanup";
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
$GLOBALS["pc"] = [1 => [473, 472], 2 => [476, 494]];
$eq(
    in_array(494, $C::dupes(), true) || in_array(498, $C::dupes(), true),
    false,
    "kept terms not in dupes",
);
$eq(
    in_array(508, $C::dupes(), true) && in_array(472, $C::dupes(), true),
    true,
    "dupes list",
);
$eq($C::check_move(1, [472, 473], [411, 412, 413]), [], "good move");
$eq(
    $C::check_move(1, [472], [411, 412, 413]),
    ["категории изменились: сейчас 472,473, в плане 472"],
    "changed cats refused",
);
$eq(
    $C::check_move(1, [472, 473], [412, 413]),
    ["у 412 не хватает предка 411", "у 413 не хватает предка 411"],
    "missing ancestor refused",
);
$eq(
    $C::check_move(1, [472, 473], [472, 411]),
    ["в новых категориях есть дубль"],
    "dupe target refused",
);
$eq(
    $C::check_move(1, [472, 473], []),
    ["пустой список новых категорий"],
    "empty target refused",
);
$eq($C::check_move(9, [], [411]), ["товар не найден"], "missing product");
$eq(
    $C::check_move(2, [476, 494], [443, 449, 494]),
    [],
    "kept 494 allowed as target",
);
$eq($C::leaf([413, 411, 412]), 413, "leaf by depth");
$GLOBALS["parents"][300] = 0;
$GLOBALS["parents"][200] = 300;
$eq($C::leaf([300, 200]), 200, "leaf not by max id");
echo "ok $ok\n";
