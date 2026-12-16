<?php
// Фрагменты шаблонов вокруг fv_get_basket и параметры кеша каталога (только чтение).
$r = $_SERVER["DOCUMENT_ROOT"];
$t = $r . "/bitrix/templates/eshop_bootstrap_v4/components/bitrix/";
foreach (
    [
        "catalog.section/fv_sliders/template.php",
        "catalog.section/bootstrap_v4/template.php",
        "catalog.element/bootstrap_v4/template.php",
    ]
    as $f
) {
    $lines = file($t . $f);
    echo "== $f (" . count($lines) . " lines)\n";
    foreach ($lines as $i => $l) {
        if (
            preg_match(
                '/fv_get_basket|\$arBasket|in_basket|inBasket|IN_BASKET/i',
                $l,
            )
        ) {
            echo $i + 1 . ": " . rtrim(mb_substr($l, 0, 200)) . "\n";
        }
    }
}
foreach (
    [
        "catalog.section/fv_sliders",
        "catalog.section/bootstrap_v4",
        "catalog.element/bootstrap_v4",
    ]
    as $d
) {
    echo "== $d files: " .
        implode(", ", array_diff(scandir($t . $d), [".", ".."])) .
        "\n";
}
echo "== _catalog_param.php cache\n";
foreach (file($r . "/catalog/_catalog_param.php") as $l) {
    if (preg_match("/CACHE|RAND/", $l)) {
        echo "  " . trim($l) . "\n";
    }
}
echo "== /catalog/index.php cache\n";
foreach (file($r . "/catalog/index.php") as $l) {
    if (preg_match("/CACHE/", $l)) {
        echo "  " . trim($l) . "\n";
    }
}
echo "== redirect.php links in site files\n";
$hits = 0;
foreach (
    new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(
            $r . "/bitrix/templates/eshop_bootstrap_v4",
            FilesystemIterator::SKIP_DOTS,
        ),
    )
    as $f
) {
    if (
        preg_match('/\.(php|js)$/', $f) &&
        strpos((string) @file_get_contents($f), "redirect.php") !== false
    ) {
        echo "  " . str_replace($r, "", $f) . "\n";
        $hits++;
    }
}
echo "  total $hits\n";
echo "== pull options\n";
foreach (
    \Bitrix\Main\Application::getConnection()
        ->query(
            "SELECT NAME, LEFT(VALUE,60) V FROM b_option WHERE MODULE_ID='pull'",
        )
        ->fetchAll()
    as $o
) {
    echo "  " . $o["NAME"] . "=" . $o["V"] . "\n";
}
