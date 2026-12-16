<?php
// Убрать из поискового индекса выключенный ИБ 8 «Товары Из 1С» и не индексировать его впредь.
// Откат: CIBlock INDEX_ELEMENT/INDEX_SECTION = Y и переиндексация.
CModule::IncludeModule('search'); CModule::IncludeModule('iblock');
global $DB;
$ib = CIBlock::GetList([], ['ID' => 8, 'CHECK_PERMISSIONS' => 'N'])->Fetch();
echo 'ИБ 8: ', $ib['NAME'], ' ACTIVE=', $ib['ACTIVE'], ' INDEX_ELEMENT=', $ib['INDEX_ELEMENT'], ' INDEX_SECTION=', $ib['INDEX_SECTION'], "\n";
if ($ib['ACTIVE'] !== 'N') exit("СТОП: ИБ 8 активен, не трогаю\n");
$ob = new CIBlock;
if (!$ob->Update(8, ['INDEX_ELEMENT' => 'N', 'INDEX_SECTION' => 'N'])) exit('СТОП: ' . $ob->LAST_ERROR . "\n");
CSearch::DeleteIndex('iblock', false, false, '8');
$r = $DB->Query("SELECT COUNT(*) c FROM b_search_content WHERE MODULE_ID='iblock' AND PARAM2='8'")->Fetch();
echo 'в индексе ИБ 8 осталось: ', $r['c'], "\n";
