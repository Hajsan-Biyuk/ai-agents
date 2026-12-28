<? if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use \Bitrix\Main\Localization\Loc;

/**
 * @global CMain $APPLICATION
 * @var array $arParams
 * @var array $item
 * @var array $actualItem
 * @var array $minOffer
 * @var array $itemIds
 * @var array $price
 * @var array $measureRatio
 * @var bool $haveOffers
 * @var bool $showSubscribe
 * @var array $morePhoto
 * @var bool $showSlider
 * @var bool $itemHasDetailUrl
 * @var string $imgTitle
 * @var string $productTitle
 * @var string $buttonSizeClass
 * @var CatalogSectionComponent $component
 */
	$preview_picture = CFile::ResizeImageGet($item['PREVIEW_PICTURE']['ID'], ['width' => 300, 'height' => 300], BX_RESIZE_IMAGE_PROPORTIONAL);
	if(empty($preview_picture['src'])) $item['PREVIEW_PICTURE']['SRC'] = TMPL_URL . '/img/no_photo.png';
	else $item['PREVIEW_PICTURE']['SRC'] = $preview_picture['src'];
?>
<div class="add-favorite js-followers-btn <?=(is_followers($item['ID']) ? 'active' : '')?>" product_id="<?=$item['ID']?>"><i class="far fa-heart"></i></div>
<div class="labels">
<?
	$pksOnHome = ($APPLICATION->GetCurPage(true) === SITE_DIR.'index.php');
	$pksLabelXml = (string)($item['PROPERTIES']['LABEL']['VALUE_XML_ID'] ?? '');
	if(!empty($item['PROPERTIES']['LABEL']['VALUE']) && !($pksOnHome && $pksLabelXml === 'SALE')){
?>
	<div class="labels__item labels__item--<?=$item['PROPERTIES']['LABEL']['VALUE_XML_ID']?>"><?=$item['PROPERTIES']['LABEL']['VALUE']?></div>
<? } ?>
</div>
<a href="<?=$item['DETAIL_PAGE_URL']?>" class="item-catalog__image">
	<img src="<?=$item['PREVIEW_PICTURE']['SRC']?>" alt="<?=htmlspecialcharsbx((string)($item["~NAME"] ?? $item["NAME"] ?? ""))?>">
</a>
<?php

if (!function_exists('pksFilledPrice')) {
	function pksFilledPrice($price, $productId): array {
		$price = is_array($price) ? $price : [];
		$pairs = [
			['RATIO_PRICE', 'PRINT_RATIO_PRICE'],
			['PRICE', 'PRINT_PRICE'],
			['BASE_PRICE', 'PRINT_BASE_PRICE'],
			['DISCOUNT_PRICE', 'PRINT_DISCOUNT_PRICE'],
		];
		foreach ($pairs as $pair) {
			$value = (float)($price[$pair[0]] ?? 0);
			if ($value <= 0) {
				continue;
			}
			$print = trim((string)($price[$pair[1]] ?? ''));
			if ($print === '' && \Bitrix\Main\Loader::includeModule('currency')) {
				$print = \CCurrencyLang::CurrencyFormat($value, (string)($price['CURRENCY'] ?? 'RUB'), true);
			}
			return ['value' => $value, 'print' => $print];
		}
		$productId = (int)$productId;
		if ($productId < 1 || !\Bitrix\Main\Loader::includeModule('catalog') || !\Bitrix\Main\Loader::includeModule('currency')) {
			return ['value' => 0.0, 'print' => ''];
		}
		global $USER;
		$groups = (is_object($USER) && method_exists($USER, 'GetUserGroupArray')) ? $USER->GetUserGroupArray() : [2];
		$optimal = \CCatalogProduct::GetOptimalPrice($productId, 1, $groups, 'N', [], defined('SITE_ID') ? SITE_ID : false);
		$result = is_array($optimal) ? ($optimal['RESULT_PRICE'] ?? []) : [];
		$value = (float)($result['DISCOUNT_PRICE'] ?? 0);
		if ($value <= 0) {
			$value = (float)($result['BASE_PRICE'] ?? 0);
		}
		if ($value <= 0) {
			return ['value' => 0.0, 'print' => ''];
		}
		return [
			'value' => $value,
			'print' => \CCurrencyLang::CurrencyFormat($value, (string)($result['CURRENCY'] ?? 'RUB'), true),
		];
	}
}

$pksFilledPrice = pksFilledPrice(isset($price) && is_array($price) ? $price : [], (int)($item['ID'] ?? 0));
if ($pksFilledPrice['value'] > 0) { ?>
<div class="item-catalog__prices">
	<div class="price-main"><?=$pksFilledPrice['print']?></div>
<?php if (function_exists('pksMob') && pksMob() && ($pksUnit = pksMobUnit($item['ITEM_MEASURE']['TITLE'] ?? '', $item['PROPERTIES']['V2_UNIT']['VALUE'] ?? '')) !== '') { ?><span class="m-unit m-only">/ <?=htmlspecialcharsbx($pksUnit)?></span><?php } ?>
</div>
<?php } ?>
<a href="<?=$item['DETAIL_PAGE_URL']?>" class="item-catalog__title"><?=$item['NAME']?></a>
<?php
$pksArticle = $item['PROPERTIES']['ARTNUMBER']['VALUE'] ?? '';
$pksArticle = is_array($pksArticle) ? '' : trim((string)$pksArticle);
if ($pksArticle !== '') { ?>
<div class="item-catalog__articul">Арт. <?=htmlspecialcharsbx($pksArticle)?></div>
<?php } ?>
<?php if (function_exists('pksMob') && pksMob()) echo $item['CAN_BUY'] ? '<div class="m-stock m-only">В наличии</div>' . pksMobBuy((int)$item['ID']) : '<div class="m-stock m-stock--order m-only">Под заказ</div>'; ?>
<? if($item['CAN_BUY']){ ?>
	<? if(isset($arResult['USER_CART'][$item['ID']])){ ?>
		<a href="#" class="btn-main js-buy-product"><img src="<?=TMPL_URL?>/img/cart-main.svg" alt="">В корзине <?=$arResult['USER_CART'][$item['ID']]?>шт</a>
	<? }else{ ?>
		<a href="#" class="btn-main js-buy-product"><img src="<?=TMPL_URL?>/img/cart-main.svg" alt="">в корзину</a>
	<? } ?>
<? }else{ ?>
<div class="item-catalog__stock">Под заказ</div>
<a href="#modal-buy-click" class="btn-main btn-main--secondary fancybox-buy-click" product="<?=htmlspecialchars($item['NAME'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')?>" data-form-title="Под заказ">Под заказ</a>
<? } ?>
