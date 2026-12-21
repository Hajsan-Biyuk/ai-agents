<?php
// Последние письма SEND_FORM (проверка тестовой заявки) — только чтение.
$r = \Bitrix\Main\Mail\Internal\EventTable::getList(["filter" => ["=EVENT_NAME" => "SEND_FORM"], "order" => ["ID" => "DESC"], "limit" => 2]);
while ($e = $r->fetch()) {
    $f = $e["C_FIELDS"];
    echo "#{$e["ID"]} {$e["DATE_INSERT"]} exec={$e["SUCCESS_EXEC"]} title=" . ($f["TITLE"] ?? "") . " fields=" . str_replace("<br> ", " | ", $f["FIELDS"] ?? "") . "\n";
}
$log = $_SERVER["DOCUMENT_ROOT"] . "/log.txt";
echo "log.txt: " . (is_file($log) ? filesize($log) . " байт, изменён " . date("d.m H:i", filemtime($log)) : "нет") . "\n";
