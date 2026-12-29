<?php
// Разово 29.12.2026: «Посудомойка в подарок» на 7 карточках, бегущая строка посадки, ответ про технику.
// python3 -I Richcomfort/tools/admin_php.py Richcomfort/backup/2026-12-29-promo11/texts.php (прежние значения — elements-before.json)
\Bitrix\Main\Loader::includeModule("iblock");
foreach ([19217, 19218, 19219, 19220, 19221, 19222, 19223] as $id) {
    CIBlockElement::SetPropertyValuesEx($id, 196, ["GIFT" => "Посудомойка в подарок"]);
}
$P = CIBlockElement::GetList([], ["IBLOCK_ID" => 195, "ID" => 19216], false, false, ["ID", "IBLOCK_ID"])->GetNextElement();
$faq = str_replace(
    "Техника не входит, но к образцу её можно подобрать со скидкой до 30%. Размер скидки рассчитывается индивидуально.",
    "Посудомойка — в подарок к образцу. Остальную технику можно подобрать со скидкой до 30%, размер скидки рассчитывается индивидуально.",
    $P->GetProperty("FAQ_ITEMS")["~VALUE"],
    $n,
);
CIBlockElement::SetPropertyValuesEx(19216, 195, ["TICKER" => "Возможен частично бартер"] + ($n === 1 ? ["FAQ_ITEMS" => $faq] : []));
CIBlock::clearIblockTagCache(195);
CIBlock::clearIblockTagCache(196);
\Bitrix\Main\Composite\Page::getInstance()->deleteAll();
$P = CIBlockElement::GetList([], ["IBLOCK_ID" => 195, "ID" => 19216], false, false, ["ID", "IBLOCK_ID"])->GetNextElement();
echo "FAQ замен {$n}, пунктов ", count($P->GetProperty("FAQ_ITEMS")["~VALUE"]), ", TICKER=", $P->GetProperty("TICKER")["~VALUE"], "\n";
$r = CIBlockElement::GetList(["SORT" => "ASC"], ["IBLOCK_ID" => 196], false, false, ["ID", "NAME", "PROPERTY_GIFT"]);
while ($x = $r->Fetch()) {
    echo $x["NAME"], ": ", $x["PROPERTY_GIFT_VALUE"], "\n";
}
