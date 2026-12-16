<?php
// Обмен 1С: какие адреса и как часто (только чтение).
$c = \Bitrix\Main\Application::getConnection();
foreach (
    $c
        ->query(
            "SELECT LEFT(REPLACE(URL,'https://krasnikovwine.ru',''),110) U, COUNT(*) N, MIN(DATE_HIT), MAX(DATE_HIT) FROM b_stat_hit
    WHERE USER_AGENT LIKE '1C+%' AND DATE_HIT > NOW() - INTERVAL 1 DAY GROUP BY U ORDER BY N DESC LIMIT 15",
        )
        ->fetchAll()
    as $r
) {
    echo implode(" | ", array_map("strval", $r)) . "\n";
}
echo "== per hour\n";
foreach (
    $c
        ->query(
            "SELECT HOUR(DATE_HIT) H, COUNT(*) N FROM b_stat_hit WHERE USER_AGENT LIKE '1C+%' AND DATE_HIT > NOW() - INTERVAL 1 DAY GROUP BY H ORDER BY H",
        )
        ->fetchAll()
    as $r
) {
    echo implode(":", array_map("strval", $r)) . "  ";
}
echo "\n== with-query hits (not 1C), top paths\n";
foreach (
    $c
        ->query(
            "SELECT LEFT(SUBSTRING_INDEX(REPLACE(URL,'https://krasnikovwine.ru',''),'?',1),70) U, COUNT(*) N FROM b_stat_hit
    WHERE URL LIKE '%?%' AND URL NOT LIKE '%redirect.php%' AND USER_AGENT NOT LIKE '1C+%' AND DATE_HIT > NOW() - INTERVAL 1 DAY GROUP BY U ORDER BY N DESC LIMIT 10",
        )
        ->fetchAll()
    as $r
) {
    echo implode(" | ", array_map("strval", $r)) . "\n";
}
foreach (
    [
        "1C_INTERVAL",
        "1C_FILE_SIZE_LIMIT",
        "1C_USE_ZIP",
        "1C_ELEMENT_ACTION",
        "1C_SECTION_ACTION",
        "1C_USE_CRC",
        "1C_SKIP_ROOT_SECTION",
        "1C_FORCE_OFFERS",
        "1C_GENERATE_PREVIEW",
        "1C_DETAIL_RESIZE",
    ]
    as $k
) {
    echo "catalog.$k=" .
        \Bitrix\Main\Config\Option::get("catalog", $k, "(def)") .
        "\n";
}
foreach (
    [
        "1C_SALE_SITE_LIST",
        "1C_EXPORT_ALLOW_DELIVERY_ORDERS",
        "1C_INTERVAL",
        "1C_FILE_SIZE_LIMIT",
        "1C_SALE_USE_ZIP",
    ]
    as $k
) {
    echo "sale.$k=" .
        \Bitrix\Main\Config\Option::get("sale", $k, "(def)") .
        "\n";
}
