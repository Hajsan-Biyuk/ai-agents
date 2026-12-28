<?php
/**
 * Баннеры главной на телефоне (макет, экран 1). Подключается из news.list/main_slider.
 * Текст — «Описание для анонса» слайда: первая строка мелкая, остальные — заголовок; фото — «Картинка для анонса».
 * Анонс пустой — показывается обычная широкая картинка слайда целиком.
 */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
/** @var array $arResult */
$mSlides = '';
foreach ($arResult['ITEMS'] as $it) {
	$link = trim((string)($it['PROPERTIES']['BTN_LINK']['VALUE'] ?? '')) ?: '/catalog/';
	if (strpos($link, '/sales') !== false) continue;
	$lines = array_values(array_filter(array_map('trim', preg_split('/\R|<br\s*\/?>/iu', strip_tags(htmlspecialcharsback((string)$it['~PREVIEW_TEXT']), '<br>')))));
	$photo = is_array($it['PREVIEW_PICTURE'] ?? null) ? (string)$it['PREVIEW_PICTURE']['SRC'] : '';
	$wide = (string)CFile::GetPath($it['PROPERTIES']['IMG']['VALUE']);
	$btn = trim((string)($it['PROPERTIES']['BTN_TITLE']['VALUE'] ?? '')) ?: 'В каталог';
	if ($lines && $photo !== '') {
		$small = count($lines) > 1 ? array_shift($lines) : '';
		$mSlides .= '<a class="m-ban" href="' . htmlspecialcharsbx($link) . '" style="--photo: url(\'' . $photo . '\')">'
			. ($small !== '' ? '<small>' . htmlspecialcharsbx($small) . '</small>' : '')
			. '<b>' . htmlspecialcharsbx(implode("\n", $lines)) . '</b><span>' . htmlspecialcharsbx($btn) . pksMobIcon('arrow') . '</span></a>';
	} elseif ($wide !== '') {
		$mSlides .= '<a class="m-ban m-ban--pic" href="' . htmlspecialcharsbx($link) . '" aria-label="' . htmlspecialcharsbx($btn) . '" style="background-image: url(\'' . $wide . '\')"></a>';
	}
}
if ($mSlides !== '') echo '<div class="m-bans m-only">' . $mSlides . '</div>';
