<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();
// Картинка плашки подраздела (Figma 181-3639) — та же функция, что в мега-меню: opt_section_image.php
require_once dirname(__DIR__, 4).'/opt_section_image.php';
foreach ($arResult['SECTIONS'] as &$arSection) {
	$arSection['OPT_IMAGE'] = atriumOptSectionImage($arSection, (int)$arParams['IBLOCK_ID'], ['width' => 120, 'height' => 120]);
}
unset($arSection);
