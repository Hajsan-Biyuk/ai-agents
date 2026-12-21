<?php
// Доходят ли сейчас заявки с форм сайта (только чтение, без личных данных)
$d = $_SERVER['DOCUMENT_ROOT'];
global $DB;
$r = $DB->Query("SELECT ID, DATE_INSERT, SUCCESS_EXEC, C_FIELDS FROM b_event WHERE EVENT_NAME='SEND_FORM' ORDER BY ID DESC LIMIT 8");
while ($e = $r->Fetch()) {
    $f = @unserialize($e['C_FIELDS']);
    echo 'mail ', $e['ID'], ' ', $e['DATE_INSERT'], ' exec=', $e['SUCCESS_EXEC'], ' «', is_array($f) ? $f['TITLE'] : '?', "»\n";
}
require_once $d . '/local/templates/pks/pks-telegram.php';
require_once $d . '/local/templates/pks/pks-b24.php';
$q = pks_telegram_queue_file();
echo 'tg queue: ', is_file($q) ? filesize($q) . ' bytes, ' . date('Y-m-d H:i', filemtime($q)) : 'нет файла', "\n";
foreach (glob($d . '/local/templates/pks/*.log') as $l) echo 'log ', basename($l), ' ', filesize($l), ' ', date('Y-m-d H:i', filemtime($l)), "\n";
$res = pks_b24_call('crm.deal.list', ['order' => ['ID' => 'DESC'], 'filter' => ['SOURCE_ID' => 'WEB'], 'select' => ['ID', 'TITLE', 'DATE_CREATE']]);
foreach (array_slice((array)($res['result'] ?? []), 0, 6) as $deal) echo 'deal ', $deal['ID'], ' ', $deal['DATE_CREATE'], ' «', $deal['TITLE'], "»\n";
if (empty($res['result'])) echo 'b24: ', json_encode($res, JSON_UNESCAPED_UNICODE), "\n";
