<?php
// Только чтение: последнее письмо SEND_FORM и журналы TG/Б24
global $DB;
$r = $DB->Query("SELECT ID, DATE_INSERT, SUCCESS_EXEC, C_FIELDS FROM b_event WHERE EVENT_NAME='SEND_FORM' ORDER BY ID DESC LIMIT 1")->Fetch();
if ($r) {
    $f = @unserialize($r['C_FIELDS']);
    if (!is_array($f)) $f = json_decode($r['C_FIELDS'], true);
    echo 'mail ', $r['ID'], ' ', $r['DATE_INSERT'], ' exec=', $r['SUCCESS_EXEC'], "\n", str_replace('<br> ', "\n", is_array($f) ? (string)$f['FIELDS'] : $r['C_FIELDS']), "\n";
}
foreach (array('telegram-queue.log', 'b24-error.log') as $n) {
    $p = $_SERVER['DOCUMENT_ROOT'] . '/local/templates/pks/' . $n;
    echo $n, ': ', is_file($p) ? filesize($p) . ' b, ' . date('Y-m-d H:i', filemtime($p)) : 'нет', "\n";
}
