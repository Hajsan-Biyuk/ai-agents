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

	// «Фото моб.» показывается по ширине экрана (app.css, ≤576px), а не по isMobile(): планшету не уходит вертикальная картинка.
	// Нет «Фото моб.» — везде «Фото».
	$IMG = CFile::GetPath($arItem['PROPERTIES']['IMG']['VALUE']);
	$IMG_MOB = $arItem['PROPERTIES']['IMG_MOB']['VALUE'] ? CFile::GetPath($arItem['PROPERTIES']['IMG_MOB']['VALUE']) : '';
	$pksStyle = "background-image: url('" . $IMG . "');" . ($IMG_MOB ? " --bg-mob: url('" . $IMG_MOB . "');" : '');
	$pksClass = 'billbord__main' . ($IMG_MOB ? ' billbord__main--mob' : '');
	$pksHref = htmlspecialcharsbx(trim($pksBtnLink) !== '' ? trim($pksBtnLink) : '/catalog/');
	$pksTitle = trim((string)$arItem['PROPERTIES']['BTN_TITLE']['VALUE']);
?>
	<? if($pksTitle !== ''){ ?>
	<div class="<?=$pksClass?>" style="<?=$pksStyle?>" id="<?=$this->GetEditAreaId($arItem['ID']);?>">
		<div class="billbord-page__content">
			<a href="<?=$pksHref?>" class="btn-main"><?=htmlspecialcharsbx($pksTitle)?></a>
		</div>
	</div>
	<? }else{ ?>
	<a href="<?=$pksHref?>" class="<?=$pksClass?>" style="<?=$pksStyle?>" id="<?=$this->GetEditAreaId($arItem['ID']);?>"></a>
	<? } ?>
<?endforeach;?>
</div><?php if (function_exists('pksMob') && pksMob()) include TMPL_PATH . '/mob/bans.php'; ?>
