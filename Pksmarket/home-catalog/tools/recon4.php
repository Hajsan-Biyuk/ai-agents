<?php
// Разведка 4 (только чтение): кто и когда трогал разделы, настройки обмена 1С
global $DB;
$q = $DB->Query("SELECT COUNT(*) c, SUM(UF_SHOW_MAIN=1) on1, SUM(UF_SORT IS NOT NULL) srt FROM b_uts_iblock_2_section");
print_r($q->Fetch());
$q = $DB->Query("SELECT ID, NAME, DEPTH_LEVEL, TIMESTAMP_X, MODIFIED_BY FROM b_iblock_section WHERE IBLOCK_ID=2 ORDER BY TIMESTAMP_X DESC LIMIT 5");
while ($r = $q->Fetch()) echo implode(' | ', $r), "\n";
$q = $DB->Query("SELECT DATE_FORMAT(TIMESTAMP_X,'%Y-%m-%d %H:%i') t, MODIFIED_BY, COUNT(*) c FROM b_iblock_section WHERE IBLOCK_ID=2 GROUP BY t, MODIFIED_BY ORDER BY t DESC LIMIT 15");
echo "--- sections by modify time\n"; while ($r = $q->Fetch()) echo implode(' | ', $r), "\n";
echo "--- event log (sections / 1c)\n";
$q = $DB->Query("SELECT TIMESTAMP_X, AUDIT_TYPE_ID, MODULE_ID, ITEM_ID, USER_ID, LEFT(DESCRIPTION,200) d FROM b_event_log WHERE AUDIT_TYPE_ID LIKE '%SECTION%' OR MODULE_ID='catalog' ORDER BY ID DESC LIMIT 15");
while ($r = $q->Fetch()) echo implode(' | ', $r), "\n";
echo "--- event log types last 60 days\n";
$q = $DB->Query("SELECT AUDIT_TYPE_ID, COUNT(*) c, MAX(TIMESTAMP_X) m FROM b_event_log WHERE TIMESTAMP_X > NOW() - INTERVAL 60 DAY GROUP BY AUDIT_TYPE_ID ORDER BY c DESC LIMIT 20");
while ($r = $q->Fetch()) echo implode(' | ', $r), "\n";
echo "--- catalog 1C options\n";
$q = $DB->Query("SELECT NAME, LEFT(VALUE,80) v FROM b_option WHERE MODULE_ID='catalog' AND NAME LIKE '1C%'");
while ($r = $q->Fetch()) echo $r['NAME'], ' = ', $r['v'], "\n";
echo "--- iblock 2 UF list settings\n";
$q = $DB->Query("SELECT ID, FIELD_NAME, SETTINGS FROM b_user_field WHERE ENTITY_ID='IBLOCK_2_SECTION'");
while ($r = $q->Fetch()) echo implode(' | ', $r), "\n";
