<?php
// php tests/photo-check-test.php
define("ABSPATH", "/");
function add_action() {}
require __DIR__ . "/../tools/sabona-photo-check.php";
$ok = 0;
$eq = function ($got, $want, $name) use (&$ok) {
    if ($got !== $want) {
        fwrite(STDERR, "FAIL $name: got " . var_export($got, true) . "\n");
        exit(1);
    }
    $ok++;
};
$C = "Sabona_Photo_Check";
$eq(
    $C::names("ЦБ-1.jpg, ЦБ-2.jpg,,a b.png"),
    ["ЦБ-1.jpg", "ЦБ-2.jpg", "ab.png"],
    "names like theme",
);
$eq($C::names(""), [], "empty field");
$idx = $C::index(["ЦБ-1.jpg", "ЦБ-2.JPG", "ЦБ-3.png", "x.jpeg"]);
$eq($C::check("ЦБ-1.jpg", $idx), "", "exists");
$eq($C::check("ЦБ-2.jpg", $idx), "ЦБ-2.JPG", "other case");
$eq($C::check("ЦБ-3.jpg", $idx), "ЦБ-3.png", "other ext");
$eq($C::check("ЦБ-4.jpg", $idx), "-", "missing");
$eq($C::check("X.jpg", $idx), "x.jpeg", "case + ext");
$eq($C::stem("ЦБ-00040718.JPG"), "цб-00040718", "stem");
$eq($C::stem(".jpg"), "", "stem of bare ext");
echo "OK $ok\n";
