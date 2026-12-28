<?php
/** «Категории» и «Ходовые товары» на главной (макет, экран 1). Подключается из /include/main-section-categories.php. */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
global $APPLICATION, $arrFilter;

// Подписи и иконки разделов по символьному коду; новый раздел появится сам — со своим названием и общей иконкой.
$mView = [
	'gipsokartonnye-materialy' => ['gips', 'Гипсо&shy;картон'],
	'drevesno-plitnyy-material' => ['plity', 'Древесные плиты'],
	'krovelnyy-materialy' => ['krovlya', 'Кровля'],
	'pilomaterialy' => ['pilo', 'Пило&shy;материалы'],
	'sukhie-smesi' => ['smesi', 'Сухие смеси'],
	'teplo-zvukoizolyatsiya' => ['teplo', 'Тепло&shy;изоляция'],
];
?>
<div class="m-home m-only">
	<div class="m-title"><b>Категории</b><a href="/catalog/">Все<?=pksMobIcon('arrow')?></a></div>
	<div class="m-cats">
		<?php
		$rs = CIBlockSection::GetList(['SORT' => 'ASC'], ['IBLOCK_ID' => CATALOG, 'GLOBAL_ACTIVE' => 'Y', 'ACTIVE' => 'Y', 'SECTION_ID' => 0], false, ['ID', 'NAME', 'CODE', 'SECTION_PAGE_URL']);
		while ($s = $rs->GetNext()) {
			if ((int)CIBlockElement::GetList([], ['IBLOCK_ID' => CATALOG, 'SECTION_ID' => $s['ID'], 'INCLUDE_SUBSECTIONS' => 'Y', 'ACTIVE' => 'Y'], []) < 1) continue;
			$v = $mView[$s['CODE']] ?? ['pilo', $s['NAME']];
			?>
		<a href="<?=$s['SECTION_PAGE_URL']?>"><?=pksMobIcon('cat-' . $v[0])?><span><?=$v[1]?></span></a>
		<?php } ?>
	</div>
	<div class="m-title"><b>Ходовые товары</b><a href="/catalog/">Все<?=pksMobIcon('arrow')?></a></div>
	<?php
	include $_SERVER['DOCUMENT_ROOT'] . '/catalog/_catalog_param.php';
	$arrFilter = [];
	$APPLICATION->IncludeComponent('bitrix:catalog.section', 'mob-grid', array_merge($_catalog_param, [
		'CACHE_TYPE' => 'A', 'FILTER_NAME' => 'arrFilter', 'SET_TITLE' => 'N', 'PAGE_ELEMENT_COUNT' => 8,
		'ELEMENT_SORT_FIELD' => 'SHOW_COUNTER', 'ELEMENT_SORT_ORDER' => 'DESC',
	]), false, ['HIDE_ICONS' => 'Y']);
	$arrFilter = [];
	?>
</div>
