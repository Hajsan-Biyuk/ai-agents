<?
if(!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
$aMenuLinksExt = array();
require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/php_interface/opt_empty_sections.php'; // пустые разделы не показывать в меню (аудит 08.12)

if($arMenuParametrs = CMax::GetDirMenuParametrs(__DIR__))
{
	$iblock_id = \Bitrix\Main\Config\Option::get('aspro.max', 'CATALOG_IBLOCK_ID', CMaxCache::$arIBlocks[SITE_ID]['aspro_max_catalog']['aspro_max_catalog'][0]);

	$arExtParams = array(
		'IBLOCK_ID' => $iblock_id,
		'MENU_PARAMS' => $arMenuParametrs,
		'SECTION_FILTER' => ($emptyIds = atriumOptEmptySectionIds($iblock_id)) ? array('!ID' => $emptyIds) : array(),	// custom filter for sections (through array_merge)
		'SECTION_SELECT' => array(),	// custom select for sections (through array_merge)
		'ELEMENT_FILTER' => array(),	// custom filter for elements (through array_merge)
		'ELEMENT_SELECT' => array(),	// custom select for elements (through array_merge)
		'MENU_TYPE' => 'catalog',

	);
	CMax::getMenuChildsExt($arExtParams, $aMenuLinksExt);
}


$aMenuLinks = array_merge($aMenuLinks, $aMenuLinksExt);
?>