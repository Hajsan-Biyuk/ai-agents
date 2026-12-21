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

use Bitrix\Conversion\Internals\MobileDetect;
$detect = new MobileDetect;
?>
<ul class="slider-billbord">
	<?foreach($arResult["ITEMS"] as $arItem):?>
	<?
		$this->AddEditAction($arItem['ID'], $arItem['EDIT_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_EDIT"));
		$this->AddDeleteAction($arItem['ID'], $arItem['DELETE_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_DELETE"), array("CONFIRM" => GetMessage('CT_BNL_ELEMENT_DELETE_CONFIRM')));
	?>
	<?
		$src = $arItem['PREVIEW_PICTURE']['SRC'];
		if($detect->isMobile()){
			if($arItem['PROPERTIES']['MOBILE']['VALUE']){
				$src = CFile::GetPath($arItem['PROPERTIES']['MOBILE']['VALUE']);
			}
		}
	?>
	<?
		// Sheer 21.12.2026: текст кнопки — свойство «Текст кнопки» (пусто — ЗАРЕЗЕРВИРОВАТЬ); ссылка «#id» открывает окно на странице (#modal-gift в footer.php)
		$link = (string)$arItem['PROPERTIES']['LINK']['VALUE'];
		$btnText = trim((string)$arItem['PROPERTIES']['BTN_TEXT']['VALUE']);
		$isModal = $link !== '' && $link[0] === '#';
	?>
	<li id="<?php echo $this->GetEditAreaId($arItem['ID']); ?>">
		<div class="slider-billbord__item" nostyle="background-image: url('<?php echo $src; ?>');">
		    <img data-lazy="<?php echo $src; ?>" />
			<a href="<?=htmlspecialcharsbx($link)?>" class="btn-main<?=$isModal ? ' fancybox' : ''?>"<?=$isModal ? ' service="' . htmlspecialcharsbx($arItem['NAME']) . '"' : ''?>><?=$btnText !== '' ? htmlspecialcharsbx($btnText) : 'ЗАРЕЗЕРВИРОВАТЬ'?></a>
		</div>
	</li>
	<?endforeach;?>
</ul>