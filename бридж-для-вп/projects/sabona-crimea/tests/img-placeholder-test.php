<?php
// php tests/img-placeholder-test.php
define("ABSPATH", "/");
function add_action() {}
require __DIR__ . "/../mu-plugins/sabona-img-placeholder.php";
$ok = 0;
$eq = function ($got, $want, $name) use (&$ok) {
    if ($got !== $want) {
        fwrite(STDERR, "FAIL $name: got " . var_export($got, true) . "\n");
        exit(1);
    }
    $ok++;
};
$have = ["ЦБ-1.jpg" => true];
$exists = function ($n) use ($have) {
    return isset($have[$n]);
};
$ph =
    "https://sabona-crimea.ru/wp-content/uploads/woocommerce-placeholder.webp";
$f = "/wp-content/uploads/wpallimport/files/";

$eq(
    sabona_img_placeholder(
        '<img src="' . $f . 'ЦБ-1.jpg" alt="a">',
        $exists,
        $ph,
    ),
    '<img src="' . $f . 'ЦБ-1.jpg" alt="a">',
    "existing kept",
);
$eq(
    sabona_img_placeholder(
        '<a href="' .
            $f .
            'ЦБ-2.jpg" class="fancybox"><img loading="lazy" src="' .
            $f .
            'ЦБ-2.jpg" alt="b"></a>',
        $exists,
        $ph,
    ),
    '<a href="' .
        $ph .
        '" class="fancybox"><img loading="lazy" src="' .
        $ph .
        '" alt="b"></a>',
    "missing: src and href replaced",
);
$eq(
    sabona_img_placeholder(
        "<img src='https://sabona-crimea.ru" . $f . "%D0%A6%D0%91-1.jpg'>",
        $exists,
        $ph,
    ),
    "<img src='https://sabona-crimea.ru" . $f . "%D0%A6%D0%91-1.jpg'>",
    "absolute url, encoded name exists",
);
$eq(
    sabona_img_placeholder(
        '<meta property="og:image" content="' . $f . 'ЦБ-2.jpg">',
        $exists,
        $ph,
    ),
    '<meta property="og:image" content="' . $f . 'ЦБ-2.jpg">',
    "only src/href",
);
$eq(
    sabona_img_placeholder(
        '<img src="/wp-content/uploads/2026/04/x.webp">',
        $exists,
        $ph,
    ),
    '<img src="/wp-content/uploads/2026/04/x.webp">',
    "other uploads untouched",
);
echo "OK $ok\n";
