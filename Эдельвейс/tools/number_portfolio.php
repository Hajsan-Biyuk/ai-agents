<?php
// Проставить «N. » в начало названий работ раздела портфолио (ИБ 4) в порядке вывода (SORT, ID).
// Повторный запуск безопасен: уже пронумерованные названия не трогает.
\Bitrix\Main\Loader::includeModule("iblock");
$sid = (int) "{{SID}}";
$el = new CIBlockElement();
$rs = CIBlockElement::GetList(
    ["SORT" => "ASC", "ID" => "ASC"],
    ["IBLOCK_ID" => 4, "SECTION_ID" => $sid, "INCLUDE_SUBSECTIONS" => "Y", "ACTIVE" => "Y", "ACTIVE_DATE" => "Y"],
    false,
    false,
    ["ID", "NAME", "CODE"],
);
$n = 0;
$done = 0;
$skip = 0;
$err = [];
while ($e = $rs->Fetch()) {
    $n++;
    if (preg_match('/^\d+\.\s/u', $e["NAME"])) {
        $skip++;
        continue;
    }
    if (!$el->Update($e["ID"], ["NAME" => $n . ". " . $e["NAME"]], false, true, false)) {
        $err[] = $e["ID"] . ": " . $el->LAST_ERROR;
        continue;
    }
    $chk = CIBlockElement::GetList([], ["ID" => $e["ID"]], false, false, ["ID", "NAME", "CODE"])->Fetch();
    if ($chk["CODE"] !== $e["CODE"]) {
        $err[] = $e["ID"] . ": CODE изменился";
    }
    $done++;
}
echo "sec=$sid всего=$n записано=$done пропущено=$skip ошибок=", count($err), "\n", implode("\n", $err);
