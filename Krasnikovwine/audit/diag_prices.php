<?php
// Только чтение: товары с последней сменой цены/остатка — для сверки с тем, что показывает сайт (кеш компонентов).
use Bitrix\Main\Application;

$c = Application::getConnection();
\Bitrix\Main\Loader::includeModule("iblock");
$rows = $c
    ->query(
        "SELECT e.ID, p.PRICE, cp.QUANTITY, cp.AVAILABLE, cp.CAN_BUY_ZERO, GREATEST(p.TIMESTAMP_X, cp.TIMESTAMP_X) t FROM b_iblock_element e JOIN b_catalog_price p ON p.PRODUCT_ID=e.ID AND p.CATALOG_GROUP_ID=2 JOIN b_catalog_product cp ON cp.ID=e.ID WHERE e.IBLOCK_ID=4 AND e.ACTIVE='Y' ORDER BY (cp.QUANTITY>0) DESC, t DESC LIMIT 40",
    )
    ->fetchAll();
foreach ($rows as $r) {
    $el = \CIBlockElement::GetList(
        [],
        ["ID" => $r["ID"], "CHECK_PERMISSIONS" => "N"],
        false,
        false,
        ["ID", "DETAIL_PAGE_URL"],
    )->GetNext();
    $r["URL"] = $el["DETAIL_PAGE_URL"] ?? "";
    $r["t"] = (string) $r["t"];
    echo json_encode($r, JSON_UNESCAPED_UNICODE) . "\n";
}
echo "TAGS\n";
foreach (
    $c
        ->query("SELECT RELATIVE_PATH, TAG FROM b_cache_tag ORDER BY ID")
        ->fetchAll()
    as $r
) {
    echo $r["RELATIVE_PATH"] . " | " . $r["TAG"] . "\n";
}
// Сбрасывает ли модуль цен и обмен 1С тегированный кеш инфоблока
foreach (
    [
        "/bitrix/modules/catalog/lib/model/price.php",
        "/bitrix/modules/catalog/lib/model/product.php",
        "/bitrix/modules/catalog/lib/model/entity.php",
        "/bitrix/components/bitrix/catalog.import.1c/component.php",
        "/bitrix/modules/iblock/classes/general/cml2.php",
    ]
    as $f
) {
    $src = @file_get_contents($_SERVER["DOCUMENT_ROOT"] . $f);
    if ($src === false) {
        echo "$f: нет\n";
        continue;
    }
    preg_match_all(
        "/.{0,60}(clearIblockTagCache|ClearTagCache|disableClearTagCache|enableClearTagCache|clearTagCache).{0,60}/",
        $src,
        $m,
    );
    echo "$f: " . count($m[0]) . "\n";
    foreach (array_slice(array_unique($m[0]), 0, 6) as $l) {
        echo "   " . trim($l) . "\n";
    }
}
