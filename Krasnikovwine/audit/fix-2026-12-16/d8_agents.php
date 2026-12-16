<?php
// Выключить агентов неиспользуемых модулей (0 записей в их таблицах), удалить агента несуществующего crm.
// Откат: UPDATE b_agent SET ACTIVE='Y' WHERE ID IN (список ниже) — список сохраняется в копиях.
global $DB;
$mods = ['im', 'calendar', 'socialnetwork', 'support', 'bizproc', 'forum', 'sender', 'landing'];
$bfile = $_SERVER['DOCUMENT_ROOT'] . '/bitrix/php_interface/include/kw_speed_backup_20261216/d8_agents_off.txt';
$ids = [];
$in = "'" . implode("','", $mods) . "'";
$q = $DB->Query("SELECT ID, MODULE_ID, AGENT_INTERVAL, NAME FROM b_agent WHERE ACTIVE='Y' AND MODULE_ID IN ($in)");
while ($a = $q->Fetch()) { $ids[] = (int)$a['ID']; file_put_contents($bfile, implode(' | ', $a) . "\n", FILE_APPEND); }
if ($ids) $DB->Query("UPDATE b_agent SET ACTIVE='N' WHERE ID IN (" . implode(',', $ids) . ")");
echo 'выключено агентов: ', count($ids), "\n";
$c = $DB->Query("SELECT * FROM b_agent WHERE MODULE_ID='crm'")->Fetch();
if ($c && !IsModuleInstalled('crm')) {
    file_put_contents($bfile, 'DELETED crm: ' . json_encode($c, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND);
    $DB->Query("DELETE FROM b_agent WHERE ID=" . (int)$c['ID']);
    echo 'удалён зависший агент crm ', $c['ID'], "\n";
}
$r = $DB->Query("SELECT COUNT(*) c FROM b_agent WHERE ACTIVE='Y'")->Fetch(); echo 'активных агентов осталось: ', $r['c'], "\n";
$r = $DB->Query("SELECT COUNT(*) c FROM b_agent WHERE ACTIVE='Y' AND AGENT_INTERVAL <= 180")->Fetch(); echo 'из них чаще 3 мин: ', $r['c'], "\n";
