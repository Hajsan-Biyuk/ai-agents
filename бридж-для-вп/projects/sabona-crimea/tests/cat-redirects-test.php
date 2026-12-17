<?php
// php tests/cat-redirects-test.php
define("ABSPATH", "/");
function add_action() {}
require __DIR__ . "/../mu-plugins/sabona-cat-redirects.php";
$ok = 0;
$eq = function ($got, $want, $name) use (&$ok) {
    if ($got !== $want) {
        fwrite(STDERR, "FAIL $name: got " . var_export($got, true) . "\n");
        exit(1);
    }
    $ok++;
};
$eq(sabona_cat_redirect_target("/catalogs/hranenie-2/"), 412, "root dupe");
$eq(
    sabona_cat_redirect_target("/catalogs/hranenie-2"),
    412,
    "no trailing slash",
);
$eq(
    sabona_cat_redirect_target("/catalogs/hranenie-2/korziny-hranenie-2/"),
    413,
    "child dupe",
);
$eq(
    sabona_cat_redirect_target("/catalogs/hranenie-2/page/3/"),
    412,
    "pagination",
);
$eq(sabona_cat_redirect_target("/catalogs/eko-posuda-2/"), 455, "eko");
$eq(
    sabona_cat_redirect_target("/catalogs/blisternaya-upakovka/"),
    0,
    "real category untouched",
);
$eq(
    sabona_cat_redirect_target(
        "/catalogs/zamki-mebelnaya-i-dvernaya-furnitura-2/",
    ),
    0,
    "kept 494 untouched",
);
$eq(
    sabona_cat_redirect_target("/catalog/hranenie-2/product/"),
    0,
    "product urls untouched",
);
$eq(sabona_cat_redirect_target("/catalogs/izdeliya/"), 0, "508 untouched");
echo "ok $ok\n";
