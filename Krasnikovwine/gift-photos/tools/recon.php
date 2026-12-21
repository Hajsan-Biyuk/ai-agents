<?php
// Разведка под фото корзин и гриссини (каталог ИБ 4) — только чтение. Запуск: run_php_once.py .env.krasnikovwine /include recon.php
\Bitrix\Main\Loader::includeModule("iblock");
$codes = [
    "korzina_podarochnaya_sanki",
    "korzina_podarochnaya_ded_moroz_malaya",
    "korzina_podarochnaya_ded_moroz_bolshaya",
    "korzina_podarochnaya_malaya",
    "korzina_podarochnaya_srednyaya",
    "korzina_podarochnaya_mini",
    "korzina_podarochnaya_bolshaya",
    "kazarinaldi_grissini_mini_s_kartofelem_i_rozmarinom_100_gr",
];
$file = function ($id) {
    if (!$id) {
        return "-";
    }
    $f = CFile::GetFileArray($id);
    return $f ? "#$id {$f["SRC"]} {$f["WIDTH"]}x{$f["HEIGHT"]} " . round($f["FILE_SIZE"] / 1024) . "КБ" : "#$id нет файла";
};
echo "== свойства-файлы ИБ 4\n";
$pr = CIBlockProperty::GetList([], ["IBLOCK_ID" => 4, "PROPERTY_TYPE" => "F"]);
while ($p = $pr->Fetch()) {
    echo "{$p["ID"]} {$p["CODE"]} «{$p["NAME"]}» multiple={$p["MULTIPLE"]} active={$p["ACTIVE"]}\n";
}
echo "== товары\n";
$r = CIBlockElement::GetList([], ["IBLOCK_ID" => 4, "CODE" => $codes, "CHECK_PERMISSIONS" => "N"], false, false, [
    "ID",
    "CODE",
    "NAME",
    "ACTIVE",
    "IBLOCK_SECTION_ID",
    "XML_ID",
    "PREVIEW_PICTURE",
    "DETAIL_PICTURE",
    "TIMESTAMP_X",
    "MODIFIED_BY",
]);
while ($e = $r->Fetch()) {
    echo "#{$e["ID"]} {$e["CODE"]} «{$e["NAME"]}» active={$e["ACTIVE"]} section={$e["IBLOCK_SECTION_ID"]} xml=" .
        substr((string) $e["XML_ID"], 0, 12) .
        "… изм. {$e["TIMESTAMP_X"]} кем={$e["MODIFIED_BY"]}\n";
    echo "   preview: " . $file($e["PREVIEW_PICTURE"]) . "\n   detail:  " . $file($e["DETAIL_PICTURE"]) . "\n";
    $pv = CIBlockElement::GetProperty(4, $e["ID"], [], ["PROPERTY_TYPE" => "F"]);
    while ($p = $pv->Fetch()) {
        if ($p["VALUE"]) {
            echo "   {$p["CODE"]}: " . $file($p["VALUE"]) . "\n";
        }
    }
}
echo "== все корзины/сани в ИБ 4\n";
$r = CIBlockElement::GetList(
    ["NAME" => "ASC"],
    ["IBLOCK_ID" => 4, ["LOGIC" => "OR", ["%NAME" => "корзин"], ["%NAME" => "сани"]], "CHECK_PERMISSIONS" => "N"],
    false,
    false,
    ["ID", "CODE", "NAME", "ACTIVE", "IBLOCK_SECTION_ID", "DETAIL_PICTURE"],
);
while ($e = $r->Fetch()) {
    echo "#{$e["ID"]} {$e["ACTIVE"]} s{$e["IBLOCK_SECTION_ID"]} {$e["CODE"]} «{$e["NAME"]}» detail=" . ($e["DETAIL_PICTURE"] ?: "-") . "\n";
}
echo "== опции обмена 1С (картинки)\n";
foreach (
    [
        "1C_DETAIL_RESIZE",
        "1C_GENERATE_PREVIEW",
        "1C_PREVIEW_WIDTH",
        "1C_PREVIEW_HEIGHT",
        "1C_DETAIL_WIDTH",
        "1C_DETAIL_HEIGHT",
        "1C_ELEMENT_ACTION",
        "1C_SKIP_ROOT_SECTION",
        "1C_USE_IBLOCK_PICTURE_SETTINGS",
    ]
    as $o
) {
    echo "$o=" . COption::GetOptionString("catalog", $o, "?") . "\n";
}
