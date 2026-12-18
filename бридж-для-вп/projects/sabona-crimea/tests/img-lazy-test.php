<?php
// php tests/img-lazy-test.php
define("ABSPATH", "/");
function add_action() {}
require __DIR__ . "/../mu-plugins/sabona-img-lazy.php";
$ok = 0;
$eq = function ($got, $want, $name) use (&$ok) {
    if ($got !== $want) {
        fwrite(STDERR, "FAIL $name: got " . var_export($got, true) . "\n");
        exit(1);
    }
    $ok++;
};
$logo =
    '<img src="https://sabona-crimea.ru/wp-content/themes/maintheme/img/logo.svg" alt="alt">';
$p1 =
    '<img src="/wp-content/uploads/wpallimport/files/ЦБ-1.jpg" alt="a" title="a">';
$p2 = '<img src="/wp-content/uploads/wpallimport/files/ЦБ-2.jpg" alt="b">';
$wp =
    '<img src="https://sabona-crimea.ru/wp-content/uploads/2026/04/a.webp" alt="" loading="lazy" decoding="async">';
$ym =
    '<img src="https://mc.yandex.ru/watch/1" style="position:absolute" alt="" />';

$eq(
    sabona_img_lazy($logo . $p1 . $p2 . $ym),
    $logo .
        $p1 .
        '<img loading="lazy" src="/wp-content/uploads/wpallimport/files/ЦБ-2.jpg" alt="b">' .
        $ym,
    "first as is, rest lazy, theme and external untouched",
);
// Главная: первой — высокий приоритет
$first = true;
$eq(
    sabona_img_lazy($logo . $p1 . $p2, $first, [], true),
    $logo .
        '<img fetchpriority="high" src="/wp-content/uploads/wpallimport/files/ЦБ-1.jpg" alt="a" title="a">' .
        '<img loading="lazy" src="/wp-content/uploads/wpallimport/files/ЦБ-2.jpg" alt="b">',
    "front page: first high",
);
$eq(
    sabona_img_lazy($wp . $p1),
    $wp .
        '<img loading="lazy" src="/wp-content/uploads/wpallimport/files/ЦБ-1.jpg" alt="a" title="a">',
    "existing loading kept and counts as first",
);
$first = true;
$eq(
    sabona_img_lazy("<IMG\nsrc='/wp-content/uploads/x.png'>", $first, [], true),
    "<img fetchpriority=\"high\"\nsrc='/wp-content/uploads/x.png'>",
    "case, newline, single quotes",
);
// Буфер может прийти кусками — «первая» не повторяется
$first = true;
sabona_img_lazy($p1, $first);
$eq(
    sabona_img_lazy($p2, $first),
    '<img loading="lazy" src="/wp-content/uploads/wpallimport/files/ЦБ-2.jpg" alt="b">',
    "state across chunks",
);
// Карточка: фото галереи и миниатюры не откладываем, похожие товары — да
$first = true;
$eq(
    sabona_img_lazy($p1 . $p1 . $p2, $first, [
        "/wp-content/uploads/wpallimport/files/ЦБ-1.jpg",
    ]),
    $p1 .
        $p1 .
        '<img loading="lazy" src="/wp-content/uploads/wpallimport/files/ЦБ-2.jpg" alt="b">',
    "card gallery kept",
);
$eq(
    sabona_img_lazy("<p>нет картинок</p><image:image>"),
    "<p>нет картинок</p><image:image>",
    "no img",
);
echo "OK $ok\n";
