<?php
// php tests/specs-fix-test.php — проверки разового mu-плагина характеристик.
define("ABSPATH", "/");
function add_action() {}
require __DIR__ . "/../tools/sabona-specs-fix.php";

$ok = 0;
function eq($got, $want, $name)
{
    global $ok;
    if ($got !== $want) {
        fwrite(
            STDERR,
            "FAIL $name: " .
                var_export($got, true) .
                " ≠ " .
                var_export($want, true) .
                "\n",
        );
        exit(1);
    }
    $ok++;
}

$specs =
    "<p><strong>Материал:</strong>Полипропилен</p><p><strong>Цвет:</strong> ассорти</p>";
$desc = "Для того чтобы Ваши продукты  долгое время&nbsp;оставались свежими.";

eq(Sabona_Specs_Fix::has_specs($specs), true, "характеристики");
eq(
    Sabona_Specs_Fix::has_specs("<p>\n<strong>Объем:</strong>\n0.22 л</p>"),
    true,
    "с переносами",
);
eq(
    Sabona_Specs_Fix::has_specs("<p>Просто текст: без тегов</p>"),
    false,
    "текст",
);
eq(Sabona_Specs_Fix::has_specs(""), false, "пусто");

eq(Sabona_Specs_Fix::classify($specs, "", ""), ["ok", ""], "уже в тексте");
eq(
    Sabona_Specs_Fix::classify("Каталог", $specs, ""),
    ["price", "catalog"],
    "Каталог + цена",
);
eq(
    Sabona_Specs_Fix::classify(" <p>каталог</p> ", "", ""),
    ["none", "catalog"],
    "Каталог без цены",
);
eq(
    Sabona_Specs_Fix::classify(
        "<p>Для того чтобы Ваши продукты долгое время оставались свежими.</p>",
        $specs,
        $desc,
    ),
    ["price", "desc"],
    "текст = описание (пробелы, &nbsp;, теги)",
);
eq(
    Sabona_Specs_Fix::classify("", "21.39", "x"),
    ["none", "empty"],
    "пусто, цена числом",
);
eq(
    Sabona_Specs_Fix::classify("Другой текст", $specs, $desc),
    ["price", "other"],
    "чужой текст",
);
eq(
    Sabona_Specs_Fix::classify("", "", ""),
    ["none", "empty"],
    "пусто и описание пустое",
);

echo "OK $ok\n";
