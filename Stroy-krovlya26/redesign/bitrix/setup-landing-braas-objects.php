<?php
// Разовый установщик: объекты посадочной /naturalnaya-cherepica/ — отдельный инфоблок со своими полями
// (раньше — раздел «Объекты» в ИБ landing-braas, характеристики одним HTML). Переносит карточки и удаляет старый раздел.
// Повторный запуск безопасен.
CModule::IncludeModule("iblock");
$src = CIBlock::GetList(
    [],
    ["CODE" => "landing-braas", "TYPE" => "info", "CHECK_PERMISSIONS" => "N"],
)->Fetch();
if (!$src) {
    exit("NO landing-braas\n");
}
$srcId = (int) $src["ID"];

$ib = CIBlock::GetList(
    [],
    [
        "CODE" => "landing-braas-objects",
        "TYPE" => "info",
        "CHECK_PERMISSIONS" => "N",
    ],
)->Fetch();
if ($ib) {
    $id = (int) $ib["ID"];
    echo "iblock exists $id\n";
} else {
    $o = new CIBlock();
    $id = $o->Add([
        "ACTIVE" => "Y",
        "NAME" => "Посадочная Braas: объекты",
        "CODE" => "landing-braas-objects",
        "IBLOCK_TYPE_ID" => "info",
        "SITE_ID" => ["s1"],
        "SORT" => 21,
        "GROUP_ID" => CIBlock::GetGroupPermissions($srcId),
        "LIST_PAGE_URL" => "",
        "DETAIL_PAGE_URL" => "",
        "SECTION_PAGE_URL" => "",
        "INDEX_ELEMENT" => "N",
        "INDEX_SECTION" => "N",
        "WORKFLOW" => "N",
        "DESCRIPTION" =>
            "Карточки блока «Объекты» на /naturalnaya-cherepica/. Порядок — по полю «Сортировка». Скрыть — снять «Активность». Пустые поля на странице не выводятся.",
        "DESCRIPTION_TYPE" => "text",
        "ELEMENTS_NAME" => "Объекты",
        "ELEMENT_NAME" => "Объект",
        "ELEMENT_ADD" => "Добавить объект",
        "ELEMENT_EDIT" => "Изменить объект",
        "ELEMENT_DELETE" => "Удалить объект",
    ]);
    if (!$id) {
        exit("IBLOCK FAIL: {$o->LAST_ERROR}\n");
    }
    echo "iblock created $id\n";
    // фото обязательно
    $f = CIBlock::GetFields($id);
    $f["PREVIEW_PICTURE"]["IS_REQUIRED"] = "Y";
    CIBlock::SetFields($id, $f);
}

$props = [
    "CITY" => ["Где (город, посёлок)", "S"],
    "AREA" => ["Площадь кровли, м²", "N"],
    "SERIES" => ["Серия (например, «Франкфуртская»)", "S"],
    "STAGE" => ["Купили на этапе (например, фундамента)", "S"],
    "STORED" => ["Хранили у нас, мес.", "N"],
];
$have = [];
$r = CIBlockProperty::GetList([], ["IBLOCK_ID" => $id]);
while ($p = $r->Fetch()) {
    $have[$p["CODE"]] = 1;
}
$sort = 100;
foreach ($props as $code => $p) {
    $sort += 10;
    if (isset($have[$code])) {
        continue;
    }
    $o = new CIBlockProperty();
    if (
        !$o->Add([
            "IBLOCK_ID" => $id,
            "CODE" => $code,
            "NAME" => $p[0],
            "PROPERTY_TYPE" => $p[1],
            "ACTIVE" => "Y",
            "SORT" => $sort,
            "COL_COUNT" => 40,
        ])
    ) {
        exit("PROP FAIL $code: {$o->LAST_ERROR}\n");
    }
}
echo "props ok\n";

// перенос из старого раздела «objects»
$sec = CIBlockSection::GetList(
    [],
    ["IBLOCK_ID" => $srcId, "CODE" => "objects"],
    false,
    ["ID"],
)->Fetch();
if (!$sec) {
    exit("old section gone, done\n");
}
$cnt = (int) CIBlockElement::GetList([], ["IBLOCK_ID" => $id], []);
$el = new CIBlockElement();
$rs = CIBlockElement::GetList(
    ["SORT" => "ASC"],
    ["IBLOCK_ID" => $srcId, "SECTION_ID" => $sec["ID"]],
    false,
    false,
    ["ID", "NAME", "SORT", "ACTIVE", "PREVIEW_TEXT", "PREVIEW_PICTURE"],
);
$old = [];
while ($e = $rs->Fetch()) {
    $old[] = (int) $e["ID"];
    if ($cnt) {
        continue; // уже переносили
    }
    $t = $e["PREVIEW_TEXT"];
    $m = function ($re) use ($t) {
        return preg_match($re, $t, $x) ? trim(strip_tags($x[1])) : "";
    };
    $new = $el->Add([
        "IBLOCK_ID" => $id,
        "NAME" => $e["NAME"],
        "ACTIVE" => $e["ACTIVE"],
        "SORT" => $e["SORT"],
        "PREVIEW_PICTURE" => $e["PREVIEW_PICTURE"]
            ? CFile::MakeFileArray($e["PREVIEW_PICTURE"])
            : false,
        "PROPERTY_VALUES" => [
            "CITY" => $m("~Где\s*<b>(.*?)</b>~u"),
            "AREA" => preg_replace(
                "~[^\d.,]~",
                "",
                $m("~Площадь\s*<b>(.*?)</b>~u"),
            ),
            "SERIES" => $m("~Серия\s*<b>(.*?)</b>~u"),
            "STAGE" => $m("~на этапе\s*(.*?),~u"),
            "STORED" => preg_replace(
                "~\D~",
                "",
                $m("~хранили\s*<b>(.*?)</b>~u"),
            ),
        ],
    ]);
    echo $new
        ? "moved {$e["ID"]} -> $new\n"
        : "MOVE FAIL {$e["ID"]}: {$el->LAST_ERROR}\n";
    if (!$new) {
        exit();
    }
}
foreach ($old as $oid) {
    CIBlockElement::Delete($oid);
}
CIBlockSection::Delete($sec["ID"]);
echo "old section {$sec["ID"]} deleted, elements " . count($old) . "\n";
