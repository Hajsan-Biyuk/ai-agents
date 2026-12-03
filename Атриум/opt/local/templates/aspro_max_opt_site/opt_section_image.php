<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
	die();
}

if (!function_exists('atriumOptSectionImage')) {
	/**
	 * Картинка раздела опта (инфоблок 80) — одна для плашек подразделов и мега-меню.
	 * 1) картинка раздела; 2) иконка из розницы images/opt-sections/<CODE>.* (у разделов опта своих картинок нет);
	 * 3) фото первого товара раздела или подразделов глубже. Нет ничего — ''.
	 */
	function atriumOptSectionImage(array $section, int $iblockId, array $size, int $resizeType = BX_RESIZE_IMAGE_PROPORTIONAL): string
	{
		$fileId = (int)($section['PICTURE']['ID'] ?? $section['PICTURE'] ?? 0);
		if (!$fileId && (string)($section['CODE'] ?? '') !== '') {
			$iconDir = '/local/templates/aspro_max_opt_site/images/opt-sections/';
			foreach (['png', 'jpg', 'jpeg', 'webp'] as $ext) {
				if (is_file($_SERVER['DOCUMENT_ROOT'] . $iconDir . $section['CODE'] . '.' . $ext)) {
					return $iconDir . $section['CODE'] . '.' . $ext;
				}
			}
		}
		if (!$fileId) {
			$el = CIBlockElement::GetList(
				['SORT' => 'ASC', 'ID' => 'DESC'],
				['IBLOCK_ID' => $iblockId, 'SECTION_ID' => (int)$section['ID'], 'INCLUDE_SUBSECTIONS' => 'Y', 'ACTIVE' => 'Y',
					['LOGIC' => 'OR', '!PREVIEW_PICTURE' => false, '!DETAIL_PICTURE' => false]],
				false, ['nTopCount' => 1], ['ID', 'PREVIEW_PICTURE', 'DETAIL_PICTURE']
			)->Fetch();
			if ($el) {
				$fileId = (int)($el['PREVIEW_PICTURE'] ?: $el['DETAIL_PICTURE']);
			}
		}
		$img = $fileId ? CFile::ResizeImageGet($fileId, $size, $resizeType) : null;
		return $img['src'] ?? '';
	}
}
