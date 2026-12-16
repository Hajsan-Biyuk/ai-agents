<?php
// Удалить из поиска записи выключенного ИБ 8 поштучно штатным CSearch::DeleteIndex
CModule::IncludeModule('search');
global $DB;
$ids = [];
$q = $DB->Query("SELECT ITEM_ID FROM b_search_content WHERE MODULE_ID='iblock' AND PARAM1='1c_catalog' AND PARAM2='8'");
while ($r = $q->Fetch()) $ids[] = $r['ITEM_ID'];
foreach ($ids as $id) CSearch::DeleteIndex('iblock', (string)$id, '1c_catalog', '8');
$r = $DB->Query("SELECT COUNT(*) c FROM b_search_content WHERE MODULE_ID='iblock' AND PARAM2='8'")->Fetch();
echo 'обработано ', count($ids), ', в индексе ИБ 8 осталось: ', $r['c'], "\n";
$r = $DB->Query("SELECT COUNT(*) c FROM b_search_content WHERE MODULE_ID='iblock' AND PARAM2='4'")->Fetch();
echo 'каталог ИБ 4 в индексе: ', $r['c'], "\n";
