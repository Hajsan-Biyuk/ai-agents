<?php
// php tests/specs-space-test.php
define("ABSPATH", "/");
function add_filter() {}
require __DIR__ . "/../mu-plugins/sabona-specs-space.php";
$ok = 0;
$eq = function ($got, $want, $name) use (&$ok) {
    if ($got !== $want) {
        fwrite(STDERR, "FAIL $name: got " . var_export($got, true) . "\n");
        exit(1);
    }
    $ok++;
};
$eq(
    sabona_specs_space(
        "<p><strong>Штрихкод:</strong>ЦБ-00039588</p><p><strong>Размер:</strong>500 мл</p>",
    ),
    "<p><strong>Штрихкод:</strong> ЦБ-00039588</p><p><strong>Размер:</strong> 500 мл</p>",
    "adds space",
);
$eq(
    sabona_specs_space("<p><strong>Цвет:</strong> белый</p>"),
    "<p><strong>Цвет:</strong> белый</p>",
    "space kept",
);
$eq(
    sabona_specs_space("<p><strong>Цвет:</strong>\nбелый</p>"),
    "<p><strong>Цвет:</strong>\nбелый</p>",
    "newline kept",
);
$eq(
    sabona_specs_space("<p><strong>Цвет:</strong>&nbsp;белый</p>"),
    "<p><strong>Цвет:</strong>&nbsp;белый</p>",
    "nbsp kept",
);
$eq(
    sabona_specs_space("<p><strong>Цвет:</strong></p>"),
    "<p><strong>Цвет:</strong></p>",
    "tag kept",
);
$eq(
    sabona_specs_space("<p><strong>Вид:</strong>&laquo;Эко&raquo;</p>"),
    "<p><strong>Вид:</strong> &laquo;Эко&raquo;</p>",
    "entity value",
);
$eq(
    sabona_specs_space("<p><strong>Важно</strong>текст 10:30</p>"),
    "<p><strong>Важно</strong>текст 10:30</p>",
    "no colon untouched",
);
// JSON-LD темы парсит характеристики так — с пробелом должно совпадать так же
preg_match_all(
    "/<p>\s*<strong>([^:]+):<\/strong>\s*([^<]+)<\/p>/i",
    sabona_specs_space("<p><strong>Объем:</strong>500 мл</p>"),
    $m,
);
$eq([$m[1][0], trim($m[2][0])], ["Объем", "500 мл"], "theme regex");
echo "OK $ok\n";
