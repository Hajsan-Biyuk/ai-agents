<?php
// Разведка 2 (только чтение): галерея карточки, настройки картинок ИБ 4, происхождение фото гриссини.
\Bitrix\Main\Loader::includeModule("iblock");
echo "== /catalog/index.php: параметры галереи\n";
$src = (string) @file_get_contents($_SERVER["DOCUMENT_ROOT"] . "/catalog/index.php");
foreach (["DETAIL_ADD_DETAIL_TO_SLIDER", "ADD_PICT_PROP", "DETAIL_DETAIL_PICTURE_MODE", "SECTION_ID_VARIABLE"] as $k) {
    echo preg_match('/"' . $k . '"\s*=>\s*([^,\n]+)/', $src, $m) ? "$k => {$m[1]}\n" : "$k — нет\n";
}
echo "== поля ИБ 4 (картинки)\n";
$f = CIBlock::GetFields(4);
foreach (["PREVIEW_PICTURE", "DETAIL_PICTURE"] as $k) {
    echo "$k: " . json_encode($f[$k]["DEFAULT_VALUE"], JSON_UNESCAPED_UNICODE) . "\n";
}
echo "== файл гриссини #45825/#45826\n";
foreach ([45825, 45826] as $id) {
    $a = CFile::GetByID($id)->Fetch();
    echo "#$id module={$a["MODULE_ID"]} orig={$a["ORIGINAL_NAME"]} desc={$a["DESCRIPTION"]} ts={$a["TIMESTAMP_X"]}\n";
}
echo "== соседние товары с картинками (размеры, MORE_PHOTO)\n";
$r = CIBlockElement::GetList(
    ["ID" => "DESC"],
    ["IBLOCK_ID" => 4, "ACTIVE" => "Y", "!DETAIL_PICTURE" => false],
    false,
    ["nTopCount" => 6],
    ["ID", "NAME", "PREVIEW_PICTURE", "DETAIL_PICTURE"],
);
while ($e = $r->Fetch()) {
    $p = CFile::GetFileArray($e["PREVIEW_PICTURE"]);
    $d = CFile::GetFileArray($e["DETAIL_PICTURE"]);
    echo "#{$e["ID"]} prev " .
        ($p ? "{$p["WIDTH"]}x{$p["HEIGHT"]}" : "-") .
        " det {$d["WIDTH"]}x{$d["HEIGHT"]} {$d["CONTENT_TYPE"]} " .
        mb_substr($e["NAME"], 0, 40) .
        "\n";
}
$cnt = CIBlockElement::GetList([], ["IBLOCK_ID" => 4, "!PROPERTY_MORE_PHOTO" => false], []);
echo "товаров с MORE_PHOTO: $cnt\n";
