<?php
// Разовый (run_php_once): три слайда «Собрать подарочный набор» в ИБ 5 «Слайдер» главной krasnikovwine.ru, 21.12.2026.
// Идемпотентно по CODE. SORT 0, создаются с конца: при равном SORT news.list ставит больший ID первым → 1, 2, 3, затем старые.
// Режим off — выключить эти три слайда (ACTIVE=N, не удалять).
CModule::IncludeModule("iblock");
$D = json_decode(base64_decode("__DATA__"), true);
$el = new CIBlockElement();
foreach (array_reverse($D["slides"]) as $s) {
    $have = CIBlockElement::GetList([], ["IBLOCK_ID" => 5, "=CODE" => $s["code"], "CHECK_PERMISSIONS" => "N"], false, false, [
        "ID",
        "ACTIVE",
    ])->Fetch();
    if ($D["mode"] === "off") {
        if ($have) {
            echo $s["code"], " -> N: ", $el->Update($have["ID"], ["ACTIVE" => "N"]) ? "ok" : "FAIL " . $el->LAST_ERROR, "\n";
        }
        continue;
    }
    if ($have) {
        echo $s["code"], " уже есть ID ", $have["ID"], " active ", $have["ACTIVE"], "\n";
        continue;
    }
    $tmp = tempnam(sys_get_temp_dir(), "kwg");
    file_put_contents($tmp, base64_decode($s["b64"]));
    $file = CFile::MakeFileArray($tmp, "image/jpeg");
    $file["name"] = $s["file"];
    $id = $el->Add([
        "IBLOCK_ID" => 5,
        "NAME" => $s["name"],
        "CODE" => $s["code"],
        "SORT" => 0,
        "ACTIVE" => "Y",
        "PREVIEW_PICTURE" => $file,
        "PROPERTY_VALUES" => ["LINK" => "#modal-gift", "BTN_TEXT" => "Собрать подарочный набор"],
    ]);
    @unlink($tmp);
    echo $s["code"], $id ? " создан ID $id" : " FAIL " . $el->LAST_ERROR, "\n";
}
BXClearCache(true, "/s1/");
echo "кеш /s1/ сброшен\nАктивные слайды по порядку показа:\n";
$r = CIBlockElement::GetList(
    ["SORT" => "ASC", "ID" => "DESC"],
    ["IBLOCK_ID" => 5, "ACTIVE" => "Y", "CHECK_PERMISSIONS" => "N"],
    false,
    false,
    ["ID", "NAME", "SORT", "PREVIEW_PICTURE", "PROPERTY_LINK", "PROPERTY_BTN_TEXT"],
);
while ($e = $r->Fetch()) {
    $f = CFile::GetFileArray($e["PREVIEW_PICTURE"]);
    echo $e["ID"],
        " | sort ",
        $e["SORT"],
        " | ",
        $e["NAME"],
        " | ",
        $f["WIDTH"],
        "x",
        $f["HEIGHT"],
        " ",
        $f["SRC"],
        " | ",
        $e["PROPERTY_LINK_VALUE"],
        " | ",
        $e["PROPERTY_BTN_TEXT_VALUE"],
        "\n";
}
