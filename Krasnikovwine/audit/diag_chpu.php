<?php
// Только чтение: SEO-ЧПУ из ИБ 9 (адрес, ожидаемый H1) — сверить с H1 на сайте при включённом кеше.
\Bitrix\Main\Loader::includeModule("iblock");
$res = CIBlockElement::GetList(
    ["ID" => "DESC"],
    ["IBLOCK_ID" => 9, "ACTIVE" => "Y", "CHECK_PERMISSIONS" => "N"],
    false,
    ["nTopCount" => 12],
    ["ID", "NAME", "PROPERTY_NEW_URL", "PROPERTY_SEO_H1"],
);
$n = CIBlockElement::GetList(
    [],
    ["IBLOCK_ID" => 9, "ACTIVE" => "Y", "CHECK_PERMISSIONS" => "N"],
    [],
);
echo "active=$n\n";
while ($el = $res->Fetch()) {
    $h1 = $el["PROPERTY_SEO_H1_VALUE"];
    $h1 = is_array($h1) ? $h1["TEXT"] ?? "" : (string) $h1;
    $h1 = trim(strip_tags($h1)) ?: $el["NAME"];
    echo json_encode(
        [
            "id" => $el["ID"],
            "url" => $el["PROPERTY_NEW_URL_VALUE"],
            "h1" => $h1,
        ],
        JSON_UNESCAPED_UNICODE,
    ) . "\n";
}
