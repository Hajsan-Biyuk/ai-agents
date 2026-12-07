<?php
@set_time_limit(300);
CModule::IncludeModule('iblock');
// 07.12 п.30: в фильтре «Душевых перегородок» только жёлтые столбцы файла RGW
foreach ([2198, 2203, 2345, 2221] as $pid) {
	CIBlockSectionPropertyLink::Set(1156, $pid, ['SMART_FILTER' => 'N']);
	echo "off $pid\n";
}
$t = microtime(true);
$index = \Bitrix\Iblock\PropertyIndex\Manager::createIndexer(80);
$index->startIndex();
$n = $index->continueIndex(0);
$index->endIndex();
\Bitrix\Iblock\PropertyIndex\Manager::checkAdminNotification();
CIBlock::clearIblockTagCache(80);
echo 'facet ', $n, ' ', round(microtime(true) - $t), "s\n";
