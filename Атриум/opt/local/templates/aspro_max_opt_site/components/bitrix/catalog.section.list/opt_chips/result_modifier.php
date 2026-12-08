<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();
require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/php_interface/opt_empty_sections.php';
// разделы без активных товаров не показываем (аудит 08.12)
$optEmpty = array_flip(atriumOptEmptySectionIds((int)$arParams['IBLOCK_ID']));
$arResult['SECTIONS'] = array_values(array_filter($arResult['SECTIONS'], fn($s) => !isset($optEmpty[(int)$s['ID']])));
// Картинка плашки подраздела (Figma 181-3639) — та же функция, что в мега-меню: opt_section_image.php
require_once dirname(__DIR__, 4).'/opt_section_image.php';
foreach ($arResult['SECTIONS'] as &$arSection) {
	$arSection['OPT_IMAGE'] = atriumOptSectionImage($arSection, (int)$arParams['IBLOCK_ID'], ['width' => 120, 'height' => 120]);
}
unset($arSection);
