<?php
// Разбор «после»: новые fuser после 14:45 и срабатывания фильтра. Только чтение, без IP.
use Bitrix\Main\Application;

$c = Application::getConnection();
$rows = function ($sql) use ($c) {
    try {
        foreach ($c->query($sql)->fetchAll() as $r) {
            echo implode(" | ", array_map(fn($v) => mb_substr((string) $v, 0, 160), $r)) . "\n";
        }
    } catch (\Throwable $e) {
        echo "ERR " . $e->getMessage() . "\n";
    }
};

echo "== fuser by 5 min since 14:30 (all | with basket | with user)\n";
$rows("SELECT CONCAT(DATE_FORMAT(f.DATE_INSERT,'%H:'), LPAD(FLOOR(MINUTE(f.DATE_INSERT)/5)*5,2,'0')) t, COUNT(*),
  SUM(EXISTS(SELECT 1 FROM b_sale_basket b WHERE b.FUSER_ID=f.ID)), SUM(f.USER_ID IS NOT NULL)
  FROM b_sale_fuser f WHERE f.DATE_INSERT >= '2026-12-16 14:30:00' GROUP BY t ORDER BY t");

echo "\n== filter events since 14:00 (time | type | uri | ua)\n";
$rows("SELECT DATE_FORMAT(TIMESTAMP_X,'%H:%i:%s'), AUDIT_TYPE_ID, LEFT(REQUEST_URI,120), LEFT(USER_AGENT,60)
  FROM b_event_log WHERE TIMESTAMP_X >= '2026-12-16 14:00:00' AND AUDIT_TYPE_ID LIKE 'SECURITY_FILTER%' ORDER BY ID LIMIT 50");

echo "\n== filter events 7d by type/day\n";
$rows("SELECT DATE(TIMESTAMP_X) d, AUDIT_TYPE_ID, COUNT(*) FROM b_event_log WHERE AUDIT_TYPE_ID LIKE 'SECURITY_FILTER%' GROUP BY d, AUDIT_TYPE_ID ORDER BY d");

echo "\n== redirect events last at\n";
$rows("SELECT MAX(TIMESTAMP_X) FROM b_event_log WHERE AUDIT_TYPE_ID='SECURITY_REDIRECT'");
