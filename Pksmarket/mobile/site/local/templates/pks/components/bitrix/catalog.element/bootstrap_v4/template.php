<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Localization\Loc;

/**
* @global CMain $APPLICATION
* @var array $arParams
* @var array $arResult
* @var CatalogSectionComponent $component
* @var CBitrixComponentTemplate $this
* @var string $templateName
* @var string $componentPath
* @var string $templateFolder
*/
$this->setFrameMode(true);

$arParams['ADD_TO_BASKET_ACTION'] = ['ADD'];

$templateLibrary = array('popup', 'fx');
$currencyList = '';

if (!empty($arResult['CURRENCIES']))
{
	$templateLibrary[] = 'currency';
	$currencyList = CUtil::PhpToJSObject($arResult['CURRENCIES'], false, true, true);
}

$templateData = array(
	'TEMPLATE_THEME' => $arParams['TEMPLATE_THEME'],
	'TEMPLATE_LIBRARY' => $templateLibrary,
	'CURRENCIES' => $currencyList,
	'ITEM' => array(
		'ID' => $arResult['ID'],
		'IBLOCK_ID' => $arResult['IBLOCK_ID'],
		'OFFERS_SELECTED' => $arResult['OFFERS_SELECTED'],
		'JS_OFFERS' => $arResult['JS_OFFERS']
	)
);
unset($currencyList, $templateLibrary);

$mainId = $this->GetEditAreaId($arResult['ID']);
$itemIds = array(
	'ID' => $mainId,
	'DISCOUNT_PERCENT_ID' => $mainId.'_dsc_pict',
	'STICKER_ID' => $mainId.'_sticker',
	'BIG_SLIDER_ID' => $mainId.'_big_slider',
	'BIG_IMG_CONT_ID' => $mainId.'_bigimg_cont',
	'SLIDER_CONT_ID' => $mainId.'_slider_cont',
	'OLD_PRICE_ID' => $mainId.'_old_price',
	'PRICE_ID' => $mainId.'_price',
	'DISCOUNT_PRICE_ID' => $mainId.'_price_discount',
	'PRICE_TOTAL' => $mainId.'_price_total',
	'SLIDER_CONT_OF_ID' => $mainId.'_slider_cont_',
	'QUANTITY_ID' => $mainId.'_quantity',
	'QUANTITY_DOWN_ID' => $mainId.'_quant_down',
	'QUANTITY_UP_ID' => $mainId.'_quant_up',
	'QUANTITY_MEASURE' => $mainId.'_quant_measure',
	'QUANTITY_LIMIT' => $mainId.'_quant_limit',
	'BUY_LINK' => $mainId.'_buy_link',
	'ADD_BASKET_LINK' => $mainId.'_add_basket_link',
	'BASKET_ACTIONS_ID' => $mainId.'_basket_actions',
	'NOT_AVAILABLE_MESS' => $mainId.'_not_avail',
	'COMPARE_LINK' => $mainId.'_compare_link',
	'TREE_ID' => $mainId.'_skudiv',
	'DISPLAY_PROP_DIV' => $mainId.'_sku_prop',
	'DESCRIPTION_ID' => $mainId.'_description',
	'DISPLAY_MAIN_PROP_DIV' => $mainId.'_main_sku_prop',
	'OFFER_GROUP' => $mainId.'_set_group_',
	'BASKET_PROP_DIV' => $mainId.'_basket_prop',
	'SUBSCRIBE_LINK' => $mainId.'_subscribe',
	'TABS_ID' => $mainId.'_tabs',
	'TAB_CONTAINERS_ID' => $mainId.'_tab_containers',
	'SMALL_CARD_PANEL_ID' => $mainId.'_small_card_panel',
	'TABS_PANEL_ID' => $mainId.'_tabs_panel'
);
$obName = $templateData['JS_OBJ'] = 'ob'.preg_replace('/[^a-zA-Z0-9_]/', 'x', $mainId);
$name = !empty($arResult['IPROPERTY_VALUES']['ELEMENT_PAGE_TITLE'])
	? $arResult['IPROPERTY_VALUES']['ELEMENT_PAGE_TITLE']
	: $arResult['NAME'];
$title = !empty($arResult['IPROPERTY_VALUES']['ELEMENT_DETAIL_PICTURE_FILE_TITLE'])
	? $arResult['IPROPERTY_VALUES']['ELEMENT_DETAIL_PICTURE_FILE_TITLE']
	: $arResult['NAME'];
$alt = !empty($arResult['IPROPERTY_VALUES']['ELEMENT_DETAIL_PICTURE_FILE_ALT'])
	? $arResult['IPROPERTY_VALUES']['ELEMENT_DETAIL_PICTURE_FILE_ALT']
	: $arResult['NAME'];

$haveOffers = !empty($arResult['OFFERS']);
if ($haveOffers)
{
	$actualItem = $arResult['OFFERS'][$arResult['OFFERS_SELECTED']] ?? reset($arResult['OFFERS']);
	$showSliderControls = false;

	foreach ($arResult['OFFERS'] as $offer)
	{
		if ($offer['MORE_PHOTO_COUNT'] > 1)
		{
			$showSliderControls = true;
			break;
		}
	}
}
else
{
	$actualItem = $arResult;
	$showSliderControls = $arResult['MORE_PHOTO_COUNT'] > 1;
}

$skuProps = array();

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

$price = $actualItem['ITEM_PRICES'][$actualItem['ITEM_PRICE_SELECTED']] ?? array();
$pksFilledPrice = pksFilledPrice($price, (int)($arResult['ID'] ?? 0));
if ((float)($price['RATIO_PRICE'] ?? 0) <= 0 && $pksFilledPrice['value'] > 0) {
	$price['RATIO_PRICE'] = $pksFilledPrice['value'];
	$price['PRINT_RATIO_PRICE'] = $pksFilledPrice['print'];
	$price['PERCENT'] = (float)($price['PERCENT'] ?? 0);
	if (empty($price['CURRENCY'])) {
		$price['CURRENCY'] = 'RUB';
	}
}
$showPrice = (float)($price['RATIO_PRICE'] ?? 0) > 0;
$GLOBALS['PKS_CARD_PRICE'][(int)($arResult['ID'] ?? 0)] = (float)($price['RATIO_PRICE'] ?? 0); // цена карточки в этом городе — для title в catalog/bootstrap_v4/element.php
$measureRatio = $actualItem['ITEM_MEASURE_RATIOS'][$actualItem['ITEM_MEASURE_RATIO_SELECTED']]['RATIO'];
$showDiscount = $showPrice && (float)$price['PERCENT'] > 0;

if ($arParams['SHOW_SKU_DESCRIPTION'] === 'Y')
{
	$skuDescription = false;
	foreach ($arResult['OFFERS'] as $offer)
	{
		if ($offer['DETAIL_TEXT'] != '' || $offer['PREVIEW_TEXT'] != '')
		{
			$skuDescription = true;
			break;
		}
	}
	$showDescription = $skuDescription || !empty($arResult['PREVIEW_TEXT']) || !empty($arResult['DETAIL_TEXT']);
}
else
{
	$showDescription = !empty($arResult['PREVIEW_TEXT']) || !empty($arResult['DETAIL_TEXT']);
}
$showBuyBtn = in_array('BUY', $arParams['ADD_TO_BASKET_ACTION']);
$buyButtonClassName = in_array('BUY', $arParams['ADD_TO_BASKET_ACTION_PRIMARY']) ? 'btn-primary' : 'btn-link';
$showAddBtn = in_array('ADD', $arParams['ADD_TO_BASKET_ACTION']);
$showButtonClassName = in_array('ADD', $arParams['ADD_TO_BASKET_ACTION_PRIMARY']) ? 'btn-primary' : 'btn-link';
$showSubscribe = $arParams['PRODUCT_SUBSCRIPTION'] === 'Y' && ($arResult['PRODUCT']['SUBSCRIBE'] === 'Y' || $haveOffers);

$arParams['MESS_BTN_BUY'] = $arParams['MESS_BTN_BUY'] ?: Loc::getMessage('CT_BCE_CATALOG_BUY');
$arParams['MESS_BTN_ADD_TO_BASKET'] = $arParams['MESS_BTN_ADD_TO_BASKET'] ?: Loc::getMessage('CT_BCE_CATALOG_ADD');
$arParams['MESS_NOT_AVAILABLE'] = $arParams['MESS_NOT_AVAILABLE'] ?: Loc::getMessage('CT_BCE_CATALOG_NOT_AVAILABLE');
$arParams['MESS_BTN_COMPARE'] = $arParams['MESS_BTN_COMPARE'] ?: Loc::getMessage('CT_BCE_CATALOG_COMPARE');
$arParams['MESS_PRICE_RANGES_TITLE'] = $arParams['MESS_PRICE_RANGES_TITLE'] ?: Loc::getMessage('CT_BCE_CATALOG_PRICE_RANGES_TITLE');
$arParams['MESS_DESCRIPTION_TAB'] = $arParams['MESS_DESCRIPTION_TAB'] ?: Loc::getMessage('CT_BCE_CATALOG_DESCRIPTION_TAB');
$arParams['MESS_PROPERTIES_TAB'] = $arParams['MESS_PROPERTIES_TAB'] ?: Loc::getMessage('CT_BCE_CATALOG_PROPERTIES_TAB');
$arParams['MESS_COMMENTS_TAB'] = $arParams['MESS_COMMENTS_TAB'] ?: Loc::getMessage('CT_BCE_CATALOG_COMMENTS_TAB');
$arParams['MESS_SHOW_MAX_QUANTITY'] = $arParams['MESS_SHOW_MAX_QUANTITY'] ?: Loc::getMessage('CT_BCE_CATALOG_SHOW_MAX_QUANTITY');
$arParams['MESS_RELATIVE_QUANTITY_MANY'] = $arParams['MESS_RELATIVE_QUANTITY_MANY'] ?: Loc::getMessage('CT_BCE_CATALOG_RELATIVE_QUANTITY_MANY');
$arParams['MESS_RELATIVE_QUANTITY_FEW'] = $arParams['MESS_RELATIVE_QUANTITY_FEW'] ?: Loc::getMessage('CT_BCE_CATALOG_RELATIVE_QUANTITY_FEW');

$brandPropCodes = ['CML2_MANUFACTURER', 'BRAND', 'MANUFACTURER'];
$brandName = '';
foreach ($brandPropCodes as $brandPropCode)
{
	if (!isset($arResult['PROPERTIES'][$brandPropCode]))
	{
		continue;
	}

	$brandPropValue = $arResult['PROPERTIES'][$brandPropCode]['VALUE'];
	if (is_array($brandPropValue))
	{
		$brandPropValue = reset($brandPropValue);
	}

	$brandPropValue = trim((string)$brandPropValue);
	if ($brandPropValue === '')
	{
		continue;
	}

	$brandName = $brandPropValue;
	break;
}

$elementSeoIntro = '';
$elementCode = (string)($arResult['CODE'] ?? '');
require $_SERVER['DOCUMENT_ROOT'] . '/local/templates/pks/seo-catalog-elements.php';
if ($elementCode !== '' && isset($elementSeoMeta[$elementCode])) {
	$seoElement = $elementSeoMeta[$elementCode];
	if (!empty($seoElement['h1'])) {
		$name = $seoElement['h1'];
	}
	if (!empty($seoElement['title'])) {
		$APPLICATION->SetTitle($seoElement['title']);
		$APPLICATION->SetPageProperty('title', $seoElement['title']);
	}
	if (!empty($seoElement['description'])) {
		$APPLICATION->SetPageProperty('description', $seoElement['description']);
	}
	$elementSeoIntro = (string)($seoElement['intro'] ?? '');
}
?>
<?php if (($v2on = include __DIR__ . '/v2_on.php') === true || (is_array($v2on) && in_array((int)$arResult['ID'], array_map('intval', $v2on), true)) || ($arParams['PKS_V2_FORCE'] ?? '') === 'Y' || (($_GET['pks_v2'] ?? '') === '1' && is_object($GLOBALS['USER'] ?? null) && $GLOBALS['USER']->IsAdmin())) { include __DIR__ . '/template_v2.php'; return; } // карточка v2 (12.2026), переключатель v2_on.php ?>
<?
$user_cart = [];
$basket = \Bitrix\Sale\Basket::loadItemsForFUser(\Bitrix\Sale\Fuser::getId(), SITE_ID);
foreach($basket as $basketItem){
	$user_cart[$basketItem->getProductId()] = $basketItem->getQuantity();
}

	if(empty($arResult['MORE_PHOTO']) || empty($arResult['MORE_PHOTO'][0])){
		$arResult['MORE_PHOTO'] = [['src' => TMPL_URL . '/img/no_photo.png']];
	}
?>
<section class="page-card" id="<?=$itemIds['ID']?>" product_id="<?=$arResult['ID']?>">
	<div class="container">
		<?$APPLICATION->IncludeComponent("bitrix:breadcrumb", "bootstrap_v4", ["PATH" => "", "SITE_ID" => "s1", "START_FROM" => "0"]);?>
		<div class="head-section">
			<h1 class="title-section"><?=$name?></h1>
			<div class="code-product">Код товара: <?=$arResult['PROPERTIES']['ARTNUMBER']['VALUE']?></div>
		</div>
<?php if (function_exists('pksMob') && pksMob()) include TMPL_PATH . '/mob/buy.php'; ?>
		<div class="row">
			<div class="col-lg-1">
				<ul class="slider-nav">
				<?
					foreach($arResult['MORE_PHOTO'] as $key => $photo){
						$file = CFile::ResizeImageGet($photo['ID'], ['width' => 200, 'height' => 200], BX_RESIZE_IMAGE_PROPORTIONAL);
						if(empty($file)) $file = ['src' => TMPL_URL . '/img/no_photo.png'];
				?>
					<li>
						<div class="slider-nav__item">
							<img src="<?=$file["src"]?>" alt="<?=htmlspecialcharsbx((string)($arResult["~NAME"] ?? $arResult["NAME"] ?? ""))?>">
						</div>
					</li>
				<? } ?>
				</ul>
			</div>
			<div class="col-lg-4 col-for">
				<ul class="slider-for">
				<?
					foreach($arResult['MORE_PHOTO'] as $key => $photo){
						$file = CFile::ResizeImageGet($photo['ID'], ['width' => 1200, 'height' => 1200], BX_RESIZE_IMAGE_PROPORTIONAL);
						if(empty($file)) $file = ['src' => TMPL_URL . '/img/no_photo.png'];
				?>
					<li>
						<a href="<?=$file["src"]?>" class="slider-for__item" data-fancybox="card">
							<img src="<?=$file["src"]?>" alt="<?=htmlspecialcharsbx((string)($arResult["~NAME"] ?? $arResult["NAME"] ?? ""))?>">
						</a>
					</li>
				<? } ?>
				</ul>
			</div>
			<div class="col-lg-4">
				<div class="card-info">
					<div class="add-favorite js-followers-btn <?=(is_followers($arResult['ID']) ? 'active' : '')?>" product_id="<?=$arResult['ID']?>"><i class="far fa-heart"></i> В избранное</div>
					<ul class="features">
					<? if(!empty($arResult['DISPLAY_PROPERTIES'])){ ?>
						<? foreach($arResult['DISPLAY_PROPERTIES'] as $elem){ ?>
						<li code="<?=$elem['CODE']?>"><?=$elem['NAME']?>: <strong><?=(is_array($elem['VALUE']) ? implode(', ', $elem['VALUE']) : $elem['VALUE'])?></strong></li>
						<? } ?>
					<? } ?>
					</ul>
					<a href="#catalog_card_info" onclick="$('.product-about__content > .tabs a.catalog_card_propertys').click();" class="btn-default">Все характеристики <i class="fas fa-chevron-right"></i></a>
					<a href="#catalog_recommendations" class="btn-relative">
						<span class="btn-relative__image">
							<img src="<?=TMPL_URL?>/img/relative1.jpg" alt="Сопутствующие товары">
						</span>
						<span class="btn-relative__text"><span>Сопутствующие товары</span> Подборка для этого товара</span>
						<i class="fas fa-chevron-right"></i>
					</a>
				</div>
			</div>
			<div class="col-lg-3">
				<div class="card-details">
					<? if ($showPrice) { ?>
					<div class="card-details__prices">
						<div class="price-main"><?=$price['PRINT_RATIO_PRICE']?></div>
					</div>
					<? } ?>
					<div class="card-details__buttons">
						<? if($arResult['CAN_BUY']){ ?>
							<div class="pks-qty">
								<button type="button" class="pks-qty__btn" data-dir="-1" aria-label="Меньше">−</button>
								<input class="quantity-num" type="text" inputmode="numeric" value="<?= (int)($arResult['USER_CART'][$arResult['ID']] ?? 1) ?: 1 ?>" aria-label="Количество">
								<button type="button" class="pks-qty__btn" data-dir="1" aria-label="Больше">+</button>
							</div>
<?php if (!empty($GLOBALS['PKS_M_CALC'])) { ?><button type="button" class="m-calc-open" data-m-sheet="m-calc"><i class="fas fa-calculator" aria-hidden="true"></i> Рассчитать количество</button><?php } ?>
							<? if(isset($arResult['USER_CART'][$arResult['ID']])){ ?>
								<a href="#" class="btn-main js-buy-product"><i class="fal fa-shopping-cart"></i> В корзине <?=$arResult['USER_CART'][$arResult['ID']]?>шт</a>
							<? }else{ ?>
								<a href="#" class="btn-main js-buy-product"><i class="fal fa-shopping-cart"></i> в корзину</a>
							<? } ?>
							<a href="#modal-buy-click" class="btn-main btn-main--secondary fancybox-buy-click" product="<?=$name?>" data-form-title="Быстрый заказ">быстрый заказ</a>
						<? }else{ ?>
							<div class="card-details__stock">Под заказ</div>
							<a href="#modal-buy-click" class="btn-main fancybox-buy-click" product="<?=$name?>" data-form-title="Под заказ">Под заказ</a>
						<? } ?>
					</div>
					<?php $pksPickup = function_exists('pksPickupInfo') ? pksPickupInfo() : null; ?>
					<?php if ($pksPickup) { ?>
					<div class="card-details__info">
						<div class="card-details__icon">
							<img src="<?=TMPL_URL?>/img/ic_card_info1.svg" alt="">
						</div>
						<div class="card-details__title"><strong>Самовывоз:</strong> <?=htmlspecialchars($pksPickup['address'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')?>. <?=htmlspecialchars($pksPickup['hours'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')?></div>
					</div>
					<div class="card-details__info">
						<div class="card-details__icon">
							<img src="<?=TMPL_URL?>/img/ic_card_info2.svg" alt="">
						</div>
						<div class="card-details__title"><strong>Доставка:</strong> в течение 1–2 дней. Стоимость по запросу.</div>
					</div>
					<?php } ?>
				</div>
			</div>
		</div>
	</div>
</section>


<section class="product-about">
	<div class="container">
		<div class="row">
			<div class="col-lg-9">
				<div class="product-about__content" id="catalog_card_info">
					<ul class="tabs">
						<li class="active"><a href="#tab_card1">Описание</a></li>
						<li><a href="#tab_card2" class="catalog_card_propertys">Характеристики</a></li>
						<li><a href="#tab_card3">Способы получения</a></li>
					</ul>
					<div class="tab-container">
						<div class="tab-pane" id="tab_card1">
							<h2>Описание товара</h2>
							<?
								$descriptionTabHtml = (string)$arResult['DETAIL_TEXT'];
								$descriptionTabHtml = preg_replace('/<h4(\b[^>]*)>/iu', '<h3$1>', $descriptionTabHtml);
								$descriptionTabHtml = preg_replace('/<\/h4>/iu', '</h3>', $descriptionTabHtml);
								echo $descriptionTabHtml;
							?>
							<?$APPLICATION->IncludeComponent("bitrix:main.include", "", ["AREA_FILE_SHOW" => "file", "PATH" => SITE_DIR."include/card-desc-tab.php"], false, ['HIDE_ICONS' => 'N']);?>
						</div>
						<div class="tab-pane" id="tab_card2">
							<h2>Характеристики товара</h2>
							<? if(!empty($arResult['DISPLAY_PROPERTIES'])){ ?>
							<div class="property-items">
								<? foreach($arResult['DISPLAY_PROPERTIES'] as $elem){ ?>
								<? //if($elem['CODE'] == 'VALUME') continue; ?>
								<div class="property">
									<div class="property__title"><?=$elem['NAME']?></div>
									<div class="property__value"><?=(is_array($elem['VALUE']) ? implode(', ', $elem['VALUE']) : $elem['VALUE'])?></div>
								</div>
								<? } ?>
							</div>
							<? } ?>
						</div>
						<div class="tab-pane" id="tab_card3">
							<h2>Способы доставки и оплаты</h2>
							<?$APPLICATION->IncludeComponent("bitrix:main.include", "", ["AREA_FILE_SHOW" => "file", "PATH" => SITE_DIR."include/card-delivery-tab.php"], false, ['HIDE_ICONS' => 'N']);?>
						</div>
					</div>
				</div>
			</div>
			<div class="col-lg-3">
				<div class="product-about__right">
					<div class="product-info">
						<div class="product-info__title"><?=htmlspecialcharsbx($brandName ?: 'Бренд не указан')?></div>
						<p>Все товары бренда <?=htmlspecialcharsbx($brandName ?: 'этого производителя')?></p>
						<div class="product-info__item"><img src="<?=TMPL_URL?>/img/ru.png" alt="">Россия - родина бренда</div>
						<div class="product-info__item"><img src="<?=TMPL_URL?>/img/ru.png" alt="">Россия - страна производства</div>
					</div>
					<div class="product-info">
						<div class="product-info__title">Комплектация</div>
						<div class="product-info__count">1 изделие в комплекте</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</section><br>
<section class="catalog catalog--recommendations">
	<div class="container">
		<div class="head-section">
			<h2 class="title-section">Похожие товары</h2>
		</div>
		<?
			include $_SERVER["DOCUMENT_ROOT"]."/catalog/_catalog_param.php";
			global $arrFilter;
			$_catalog_param = array_merge($_catalog_param, array("CACHE_TYPE" => "A", "FILTER_NAME" => "arrFilter", "SET_TITLE" => "N", "PAGE_ELEMENT_COUNT" => 10, "ELEMENT_SORT_FIELD" => "ID"));
			$arrFilter['=SECTION_ID'] = $arResult['IBLOCK_SECTION_ID'];
			$APPLICATION->IncludeComponent(
				"bitrix:catalog.section",
				"slider-catalog",
				$_catalog_param,
				$component,
				array('HIDE_ICONS' => 'Y')
			);
			$arrFilter = [];
		?>
	</div>
</section>

<?$APPLICATION->IncludeComponent("bitrix:main.include", "", ["AREA_FILE_SHOW" => "file", "PATH" => SITE_DIR."include/section-card-maintenance.php"], false, ['HIDE_ICONS' => 'Y']);?>

<section class="catalog catalog--recommendations" id="catalog_recommendations">
	<div class="container">
		<div class="head-section">
			<h2 class="title-section">Сопутствующие товары</h2>
		</div>
		<?
			include $_SERVER["DOCUMENT_ROOT"]."/catalog/_catalog_param.php";
			global $arrFilter;
			$_catalog_param = array_merge($_catalog_param, array("CACHE_TYPE" => "A", "FILTER_NAME" => "arrFilter", "SET_TITLE" => "N", "PAGE_ELEMENT_COUNT" => 10, "ELEMENT_SORT_FIELD" => "ID"));
			$SOPUTKA = $arResult['IBLOCK_SECTION_ID'];
			$ParentsSection = GetParentsSection($arResult['IBLOCK_SECTION_ID']);
			foreach($ParentsSection as $elem){
				$section_list = CIBlockSection::GetList([], ['IBLOCK_ID' => CATALOG, 'ID' => $elem], false, ["ID", "UF_*"]);
				if($section = $section_list->GetNext()){
					if(!empty($section['UF_SOPUTKA'])){
						$SOPUTKA = $section['UF_SOPUTKA'];
					}
				}
			}
			
			$arrFilter['=SECTION_ID'] = $SOPUTKA;
			$APPLICATION->IncludeComponent(
				"bitrix:catalog.section",
				"slider-catalog",
				$_catalog_param,
				$component,
				array('HIDE_ICONS' => 'Y')
			);
			$arrFilter = [];
		?>
	</div>
</section>
<script type="application/ld+json">
<?
$pksSchemaHost = preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? 'pksmarket.ru'));
$pksSchemaOrigin = ((\CMain::IsHTTPS() ? 'https' : 'http') . '://' . $pksSchemaHost);
$pksAbsUrl = static function ($src) use ($pksSchemaOrigin) {
	$src = trim((string)$src);
	if ($src === '') {
		return '';
	}
	if (preg_match('#^https?://#i', $src)) {
		return $src;
	}
	return $pksSchemaOrigin . ($src[0] === '/' ? $src : '/' . $src);
};
$pksSchemaImage = '';
$pksPhotoId = 0;
if (!empty($arResult['MORE_PHOTO'][0]['ID'])) {
	$pksPhotoId = (int)$arResult['MORE_PHOTO'][0]['ID'];
} elseif (!empty($arResult['DETAIL_PICTURE']['ID'])) {
	$pksPhotoId = (int)$arResult['DETAIL_PICTURE']['ID'];
} elseif (!empty($arResult['PREVIEW_PICTURE']['ID'])) {
	$pksPhotoId = (int)$arResult['PREVIEW_PICTURE']['ID'];
}
if ($pksPhotoId > 0) {
	$pksFile = CFile::ResizeImageGet($pksPhotoId, ['width' => 1200, 'height' => 1200], BX_RESIZE_IMAGE_PROPORTIONAL);
	$pksSrc = is_array($pksFile) ? (string)($pksFile['src'] ?? '') : '';
	if ($pksSrc !== '' && stripos($pksSrc, 'no_photo') === false && stripos($pksSrc, 'logo.svg') === false) {
		$pksSchemaImage = $pksAbsUrl($pksSrc);
	}
}
$pksSchemaDesc = html_entity_decode(strip_tags((string)($arResult['DETAIL_TEXT'] ?: $arResult['PREVIEW_TEXT'] ?: '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
$pksSchemaDesc = trim(preg_replace('/\s+/u', ' ', $pksSchemaDesc));
$pksSku = trim((string)($arResult['PROPERTIES']['ARTNUMBER']['VALUE'] ?? ''));
$productSchema = [
	'@context' => 'https://schema.org',
	'@type' => 'Product',
	'name' => $name,
	'description' => $pksSchemaDesc,
];
if ($pksSku !== '') {
	$productSchema['sku'] = $pksSku;
}
$productSchema['brand'] = $brandName !== '' ? $brandName : 'ПКС Маркет';
if ($pksSchemaImage !== '') {
	$productSchema['image'] = $pksSchemaImage;
}
$pksOffer = [
	'@type' => 'Offer',
	'url' => $pksSchemaOrigin . $APPLICATION->GetCurPage(false),
	'priceCurrency' => (string)($price['CURRENCY'] ?: 'RUB'),
	'availability' => !empty($arResult['CAN_BUY'])
		? 'https://schema.org/InStock'
		: 'https://schema.org/OutOfStock',
];
if ($showPrice) {
	$pksOffer['price'] = (float)$price['RATIO_PRICE'];
}
$productSchema['offers'] = $pksOffer;
echo json_encode($productSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
</script>
<? if ($elementSeoIntro !== '') { ?>
<section class="section-info">
	<div class="container">
		<div class="article-content"><?=$elementSeoIntro?></div>
	</div>
</section>
<? } ?>
<?$APPLICATION->IncludeComponent("bitrix:main.include", "", ["AREA_FILE_SHOW" => "file", "PATH" => SITE_DIR."include/section-card-delivery.php"], false, ['HIDE_ICONS' => 'Y']);?>