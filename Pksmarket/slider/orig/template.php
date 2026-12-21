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
<div class="billbord__main_slider">
<?foreach($arResult["ITEMS"] as $key => $arItem):?>
<?
	$pksBtnLink = (string)($arItem['PROPERTIES']['BTN_LINK']['VALUE'] ?? '');
	if (strpos($pksBtnLink, '/sales') !== false) { continue; }
	$this->AddEditAction($arItem['ID'], $arItem['EDIT_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_EDIT"));
	$this->AddDeleteAction($arItem['ID'], $arItem['DELETE_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_DELETE"), array("CONFIRM" => GetMessage('CT_BNL_ELEMENT_DELETE_CONFIRM')));
	
	$IMG = CFile::GetPath($arItem['PROPERTIES']['IMG']['VALUE']);
	if(isMobile()) $IMG = CFile::GetPath($arItem['PROPERTIES']['IMG_MOB']['VALUE']);
?>
	<? if(!empty($arItem['PROPERTIES']['BTN_TITLE']['VALUE'])){ ?>
	<div class="billbord__main" style="background-image: url('<?=$IMG?>');" id="<?=$this->GetEditAreaId($arItem['ID']);?>">
		<div class="billbord-page__content" style="padding-left: 0;position: absolute;bottom: 15px;">
			<a href="<?=$arItem['PROPERTIES']['BTN_LINK']['VALUE']?>" class="btn-main"><?=$arItem['PROPERTIES']['BTN_TITLE']['VALUE']?></a>
		</div>
	</div>
	<? }else{ ?>
	<a href="<?=$arItem['PROPERTIES']['BTN_LINK']['VALUE']?>" class="billbord__main" style="background-image: url('<?=$IMG?>');" id="<?=$this->GetEditAreaId($arItem['ID']);?>"></a>
	<? } ?>
<?endforeach;?>
</div>
