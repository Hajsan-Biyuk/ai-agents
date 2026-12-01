<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();
/** @var array $arParams */
/** @var array $arResult */
/** @global CMain $APPLICATION */
/** @global CUser $USER */
/** @global CDatabase $DB */
/** @var CBitrixComponentTemplate $this */
/** @var string $templateName */
/** @var string $templateFile */
/** @var string $templateFolder */
/** @var string $componentPath */
/** @var CBitrixComponent $component */
$this->setFrameMode(true);
?>
<ul class="slidebar-catalog">
<?php
	foreach ($arResult['SECTIONS'] as &$arSection){
		if(LANGUAGE_ID == 'en'){
			$NAME = (!empty($arSection['UF_NAME_EN']) ? $arSection['UF_NAME_EN'] : $arSection['NAME']);
		}
		else{
			$NAME = $arSection['NAME'];
		}
?>
	<li <?=($arParams['CUR_SECTION'] == $arSection['ID'] ? 'class="active"' : '')?>><a href="<?=$arSection['SECTION_PAGE_URL']?>"><?=$NAME?></a></li>
<?php
	}
?>
</ul>