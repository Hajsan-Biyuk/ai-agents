<?php
// Цены раздела «Гипсокартон» по типам и привязка городов к типам цен. Только чтение.
$c = \Bitrix\Main\Application::getConnection();
echo "== cities PRICE_ID\n";
foreach ($c->query("SELECT e.ID, e.NAME, p.CODE, v.VALUE FROM b_iblock_element e JOIN b_iblock_element_property v ON v.IBLOCK_ELEMENT_ID=e.ID
    JOIN b_iblock_property p ON p.ID=v.IBLOCK_PROPERTY_ID WHERE e.IBLOCK_ID=15 AND e.ACTIVE='Y' AND p.CODE IN ('PRICE_ID','LINK')")->fetchAll() as $r) echo implode(" | ", $r) . "\n";
echo "\n== gipsokarton products: id | name | BASE | KRASNODAR | MARIUPOL | qty\n";
$sec = $c->queryScalar("SELECT ID FROM b_iblock_section WHERE IBLOCK_ID=2 AND CODE='gipsokarton'");
foreach ($c->query("SELECT e.ID, LEFT(e.NAME,50) N,
    (SELECT PRICE FROM b_catalog_price WHERE PRODUCT_ID=e.ID AND CATALOG_GROUP_ID=1) B,
    (SELECT PRICE FROM b_catalog_price WHERE PRODUCT_ID=e.ID AND CATALOG_GROUP_ID=5) K,
    (SELECT PRICE FROM b_catalog_price WHERE PRODUCT_ID=e.ID AND CATALOG_GROUP_ID=6) M,
    (SELECT QUANTITY FROM b_catalog_product WHERE ID=e.ID) Q
    FROM b_iblock_element e JOIN b_iblock_section_element se ON se.IBLOCK_ELEMENT_ID=e.ID
    JOIN b_iblock_section s ON s.ID=se.IBLOCK_SECTION_ID
    JOIN b_iblock_section p ON p.ID=$sec AND s.LEFT_MARGIN>=p.LEFT_MARGIN AND s.RIGHT_MARGIN<=p.RIGHT_MARGIN
    WHERE e.ACTIVE='Y' ORDER BY e.NAME")->fetchAll() as $r) echo implode(" | ", $r) . "\n";
echo "\n== price rows with PRICE=0 by type\n";
foreach ($c->query("SELECT CATALOG_GROUP_ID, COUNT(*), SUM(PRICE=0) FROM b_catalog_price GROUP BY CATALOG_GROUP_ID")->fetchAll() as $r) echo implode(" | ", $r) . "\n";
echo "\n== active products: has any price>0 in any type | none\n";
echo $c->queryScalar("SELECT COUNT(*) FROM b_iblock_element e WHERE e.IBLOCK_ID=2 AND e.ACTIVE='Y' AND EXISTS(SELECT 1 FROM b_catalog_price p WHERE p.PRODUCT_ID=e.ID AND p.PRICE>0)") . " | ";
echo $c->queryScalar("SELECT COUNT(*) FROM b_iblock_element e WHERE e.IBLOCK_ID=2 AND e.ACTIVE='Y' AND NOT EXISTS(SELECT 1 FROM b_catalog_price p WHERE p.PRODUCT_ID=e.ID AND p.PRICE>0)") . "\n";
echo "\n== grep price logic in templates\n";
$root = $_SERVER["DOCUMENT_ROOT"];
foreach (["/local/templates/pks/components/bitrix/catalog.item/bootstrap_v4/card/template.php", "/catalog/index.php", "/catalog/_catalog_param.php"] as $f) {
    foreach (@file($root . $f) ?: [] as $i => $l) if (preg_match('/PRICE_CODE|PRICE_ID|CITY|getCurrentCityInfo|MIN_PRICE|ITEM_PRICES/', $l)) echo $f . ":" . ($i + 1) . ": " . trim(mb_substr($l, 0, 170)) . "\n";
}
