<?php
/**
 * Разделы каталога без активных товаров (вместе с подразделами) — для фильтра '!ID' в меню.
 * Разделы не выключаем: придут товары из 1С — раздел сам вернётся в меню.
 * Кеш сбрасывается тегом инфоблока (любая правка товара/раздела) и не живёт дольше часа.
 */
function atriumOptEmptySectionIds($iblockId = 80)
{
	$cache = \Bitrix\Main\Data\Cache::createInstance();
	if ($cache->initCache(3600, 'opt_empty_sections_' . $iblockId, '/opt_empty_sections')) {
		return $cache->getVars();
	}
	$cache->startDataCache();
	$tagged = \Bitrix\Main\Application::getInstance()->getTaggedCache();
	$tagged->startTagCache('/opt_empty_sections');
	$tagged->registerTag('iblock_id_' . $iblockId);
	$tagged->endTagCache();

	$ids = [];
	$id = (int)$iblockId;
	$r = \Bitrix\Main\Application::getConnection()->query(
		"SELECT s.ID FROM b_iblock_section s WHERE s.IBLOCK_ID=$id AND s.GLOBAL_ACTIVE='Y' AND NOT EXISTS (
			SELECT 1 FROM b_iblock_section_element se
			JOIN b_iblock_section s2 ON s2.ID=se.IBLOCK_SECTION_ID
			JOIN b_iblock_element e ON e.ID=se.IBLOCK_ELEMENT_ID AND e.ACTIVE='Y'
			WHERE s2.IBLOCK_ID=$id AND s2.LEFT_MARGIN>=s.LEFT_MARGIN AND s2.RIGHT_MARGIN<=s.RIGHT_MARGIN)"
	);
	while ($a = $r->fetch()) {
		$ids[] = (int)$a['ID'];
	}
	$cache->endDataCache($ids);
	return $ids;
}

/** Адреса тех же разделов — для списков, где есть только ссылка (выпадашка в крошках). */
function atriumOptEmptySectionUrls($iblockId = 80)
{
	static $urls = null;
	if ($urls === null) {
		$urls = [];
		if ($ids = atriumOptEmptySectionIds($iblockId)) {
			$rs = CIBlockSection::GetList([], ['IBLOCK_ID' => $iblockId, 'ID' => $ids], false, ['ID', 'SECTION_PAGE_URL']);
			while ($s = $rs->GetNext()) {
				$urls[$s['SECTION_PAGE_URL']] = true;
			}
		}
	}
	return $urls;
}
