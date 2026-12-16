<?php
// Срок хранения пустых fuser: агент очистки и распределение по дате обновления. Только чтение.
$c = \Bitrix\Main\Application::getConnection();
foreach ($c->query("SELECT ID, MODULE_ID, NAME, ACTIVE, AGENT_INTERVAL, LAST_EXEC, NEXT_EXEC FROM b_agent WHERE NAME LIKE '%deleteOld%' OR NAME LIKE '%ClearOld%' OR NAME LIKE '%Fuser%'")->fetchAll() as $r) {
    echo implode(" | ", $r) . "\n";
}
foreach ($c->query("SELECT MIN(DATE_UPDATE), SUM(DATE_UPDATE < NOW() - INTERVAL 30 DAY), SUM(DATE_UPDATE < NOW() - INTERVAL 20 DAY), SUM(DATE_UPDATE < NOW() - INTERVAL 10 DAY) FROM b_sale_fuser WHERE USER_ID IS NULL")->fetchAll() as $r) {
    echo "anon fuser: min upd | >30d | >20d | >10d: " . implode(" | ", $r) . "\n";
}
foreach ($c->query("SELECT DATE(DATE_INSERT) d, COUNT(*) FROM b_sale_fuser WHERE DATE_INSERT >= NOW() - INTERVAL 40 DAY GROUP BY d ORDER BY d")->fetchAll() as $r) {
    echo implode(" | ", $r) . "\n";
}
