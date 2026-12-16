<?php
// Боты и места вызова fv_get_basket (только чтение).
$c = \Bitrix\Main\Application::getConnection();
echo "== searcher hits last 24h by UA\n";
foreach (
    $c
        ->query(
            "SELECT LEFT(USER_AGENT,90) A, COUNT(*) N FROM b_stat_searcher_hit WHERE DATE_HIT > NOW() - INTERVAL 1 DAY GROUP BY A ORDER BY N DESC LIMIT 15",
        )
        ->fetchAll()
    as $r
) {
    echo "  " . implode(" | ", $r) . "\n";
}
echo "== searcher hits last 24h by URL type\n";
foreach (
    $c
        ->query(
            "SELECT CASE WHEN URL LIKE '%/filter/%' THEN 'filter' WHEN URL LIKE '%redirect.php%' THEN 'redirect.php'
    WHEN URL LIKE '%?%' THEN 'with query' WHEN URL LIKE '%/catalog/%' THEN 'catalog' ELSE 'other' END T, COUNT(*) N
    FROM b_stat_searcher_hit WHERE DATE_HIT > NOW() - INTERVAL 1 DAY GROUP BY T ORDER BY N DESC",
        )
        ->fetchAll()
    as $r
) {
    echo "  " . implode(" | ", $r) . "\n";
}
echo "== all hits last 24h by URL type (b_stat_hit)\n";
foreach (
    $c
        ->query(
            "SELECT CASE WHEN URL LIKE '%/filter/%' THEN 'filter' WHEN URL LIKE '%redirect.php%' THEN 'redirect.php'
    WHEN URL LIKE '%?%' THEN 'with query' WHEN URL LIKE '%/catalog/%' THEN 'catalog' ELSE 'other' END T, COUNT(*) N
    FROM b_stat_hit WHERE DATE_HIT > NOW() - INTERVAL 1 DAY GROUP BY T ORDER BY N DESC",
        )
        ->fetchAll()
    as $r
) {
    echo "  " . implode(" | ", $r) . "\n";
}
echo "== top UA in b_stat_hit 24h\n";
foreach (
    $c
        ->query(
            "SELECT LEFT(USER_AGENT,90) A, COUNT(*) N FROM b_stat_hit WHERE DATE_HIT > NOW() - INTERVAL 1 DAY GROUP BY A ORDER BY N DESC LIMIT 12",
        )
        ->fetchAll()
    as $r
) {
    echo "  " . implode(" | ", $r) . "\n";
}
echo "== fv_get_basket / GetBasketUserID usages\n";
$root = $_SERVER["DOCUMENT_ROOT"];
$it = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator(
        $root . "/bitrix/templates/eshop_bootstrap_v4",
        FilesystemIterator::SKIP_DOTS,
    ),
);
$dirs = [
    $it,
    new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(
            $root . "/include",
            FilesystemIterator::SKIP_DOTS,
        ),
    ),
];
foreach ($dirs as $d) {
    foreach ($d as $f) {
        if (
            substr($f, -4) === ".php" &&
            preg_match_all(
                "/fv_get_basket|GetBasketUserID|Fuser::getId|GetCountryPicture|set_in_stok_products/",
                (string) @file_get_contents($f),
                $m,
            )
        ) {
            echo "  " .
                str_replace($root, "", $f) .
                " : " .
                implode(",", array_unique($m[0])) .
                "\n";
        }
    }
}
echo "== robots.txt\n" . @file_get_contents($root . "/robots.txt");
