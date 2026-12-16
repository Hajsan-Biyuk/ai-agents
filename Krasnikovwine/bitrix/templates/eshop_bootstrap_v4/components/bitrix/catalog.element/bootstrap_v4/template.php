<?php if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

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
	$actualItem = isset($arResult['OFFERS'][$arResult['OFFERS_SELECTED']])
		? $arResult['OFFERS'][$arResult['OFFERS_SELECTED']]
		: reset($arResult['OFFERS']);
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
$price = $actualItem['ITEM_PRICES'][$actualItem['ITEM_PRICE_SELECTED']];
$measureRatio = $actualItem['ITEM_MEASURE_RATIOS'][$actualItem['ITEM_MEASURE_RATIO_SELECTED']]['RATIO'];
$showDiscount = $price['PERCENT'] > 0;

$showDescription = !empty($arResult['PREVIEW_TEXT']) || !empty($arResult['DETAIL_TEXT']);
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

$positionClassMap = array(
	'left' => 'product-item-label-left',
	'center' => 'product-item-label-center',
	'right' => 'product-item-label-right',
	'bottom' => 'product-item-label-bottom',
	'middle' => 'product-item-label-middle',
	'top' => 'product-item-label-top'
);

$discountPositionClass = 'product-item-label-big';
if ($arParams['SHOW_DISCOUNT_PERCENT'] === 'Y' && !empty($arParams['DISCOUNT_PERCENT_POSITION']))
{
	foreach (explode('-', $arParams['DISCOUNT_PERCENT_POSITION']) as $pos)
	{
		$discountPositionClass .= isset($positionClassMap[$pos]) ? ' '.$positionClassMap[$pos] : '';
	}
}

$labelPositionClass = 'product-item-label-big';
if (!empty($arParams['LABEL_PROP_POSITION']))
{
	foreach (explode('-', $arParams['LABEL_PROP_POSITION']) as $pos)
	{
		$labelPositionClass .= isset($positionClassMap[$pos]) ? ' '.$positionClassMap[$pos] : '';
	}
}

$themeClass = isset($arParams['TEMPLATE_THEME']) ? ' bx-'.$arParams['TEMPLATE_THEME'] : '';

// ============================================================================
// ГОТОВИМ ДАННЫЕ ДЛЯ SCHEMA.ORG
// ============================================================================

// Получаем производителя для поля brand
$brand = '';
if (!empty($arResult['DISPLAY_PROPERTIES'][$arParams['BRAND_PROPERTY']])) {
	$brand = $arResult['DISPLAY_PROPERTIES'][$arParams['BRAND_PROPERTY']]['DISPLAY_VALUE'];
	if (is_array($brand)) {
		$brand = implode(', ', $brand);
	}
}

// Получаем основное изображение
$mainImage = '';
if (!empty($arResult['DETAIL_PICTURE']['SRC'])) {
	$mainImage = $arResult['DETAIL_PICTURE']['SRC'];
} elseif (!empty($arResult['PREVIEW_PICTURE']['SRC'])) {
	$mainImage = $arResult['PREVIEW_PICTURE']['SRC'];
} elseif (!empty($arResult['MORE_PHOTO'][0]['SRC'])) {
	$mainImage = $arResult['MORE_PHOTO'][0]['SRC'];
}

// Массив всех изображений
$images = array();
if (!empty($arResult['MORE_PHOTO'])) {
	foreach ($arResult['MORE_PHOTO'] as $photo) {
		if (!empty($photo['SRC'])) {
			$images[] = $photo['SRC'];
		}
	}
}

// Если основного изображения нет, берём первое из MORE_PHOTO
if (empty($mainImage) && !empty($images)) {
	$mainImage = $images[0];
}

// Статус наличия
$availability = ($actualItem['CAN_BUY'] && !empty($actualItem['PRODUCT']['QUANTITY'])) 
	? 'InStock' 
	: 'OutOfStock';

// Рейтинг (если есть в системе)
$rating = 0;
$ratingCount = 0;
if (!empty($arResult['RATING']) && !empty($arResult['RATING_COUNT'])) {
	$rating = $arResult['RATING'];
	$ratingCount = $arResult['RATING_COUNT'];
}

// URL текущей страницы
$pageUrl = 'https://krasnikovwine.ru' . $APPLICATION->GetCurPage(false); // без ?меток и Host: шаблон кешируется

// SKU (артикул)
$sku = !empty($arResult['DETAIL_PAGE_URL']) 
	? $arResult['ID'] 
	: '';

// ============================================================================
// СБОР ХАРАКТЕРИСТИК ДЛЯ SCHEMA.ORG
// ============================================================================
$additionalProperties = array();

// Нужно указать какие свойства считаются характеристиками
// Пример: VOLUME, FORTRESS, TASTING_NOTES и т.д.
$schemaPropertyCodes = array(
	'VOLUME' => 'Объём',
	'FORTRESS' => 'Крепость',
	'COLOR' => 'Цвет',
	'TASTE_PROFILE' => 'Профиль вкуса',
	'AROMA' => 'Аромат',
	'MANUFACTURER' => 'Производитель',
	'COUNTRY' => 'Страна',
	'REGION' => 'Регион',
	'TYPE' => 'Тип',
	'YEAR' => 'Год выпуска',
	'AGING_YEARS' => 'Выдержка',
	'ALCOHOL' => 'Алкоголь',
	'god' => 'Год'
);

if (!empty($arResult['DISPLAY_PROPERTIES'])) {
	foreach ($arResult['DISPLAY_PROPERTIES'] as $propCode => $property) {
		if (isset($schemaPropertyCodes[$propCode]) || isset($schemaPropertyCodes[$property['CODE']])) {
			$propName = isset($schemaPropertyCodes[$propCode]) 
				? $schemaPropertyCodes[$propCode] 
				: $schemaPropertyCodes[$property['CODE']];
			
			$propValue = is_array($property['DISPLAY_VALUE']) 
				? implode(', ', $property['DISPLAY_VALUE']) 
				: $property['DISPLAY_VALUE'];
			
			if (!empty($propValue)) {
				$additionalProperties[] = array(
					'name' => $propName,
					'value' => $propValue
				);
			}
		}
	}
}

?>
<!-- ============================================================================
  SCHEMA.ORG PRODUCT MARKUP (JSON-LD)
  Полная микроразметка продукта с характеристиками
============================================================================ -->
<script type="application/ld+json">
{
  "@context": "https://schema.org/",
  "@type": "Product",
  "name": "<?=htmlspecialchars($name, ENT_QUOTES, 'UTF-8')?>",
  "description": "<?=htmlspecialchars(!empty($arResult['PREVIEW_TEXT']) ? strip_tags($arResult['PREVIEW_TEXT']) : strip_tags($arResult['NAME']), ENT_QUOTES, 'UTF-8')?>",
  "url": "<?=htmlspecialchars($pageUrl, ENT_QUOTES, 'UTF-8')?>",
  "image": [
    <?php 
    $imageOutput = array();
    foreach ($images as $image) {
        $imageOutput[] = '"'.htmlspecialchars($image, ENT_QUOTES, 'UTF-8').'"';
    }
    if (!empty($imageOutput)) {
        echo implode(',', $imageOutput);
    } else {
        echo '"'.htmlspecialchars($mainImage, ENT_QUOTES, 'UTF-8').'"';
    }
    ?>
  ],
  <?php if (!empty($brand)): ?>
  "brand": {
    "@type": "Brand",
    "name": "<?=htmlspecialchars($brand, ENT_QUOTES, 'UTF-8')?>"
  },
  <?php endif; ?>
  <?php if (!empty($sku)): ?>
  "sku": "<?=htmlspecialchars($sku, ENT_QUOTES, 'UTF-8')?>",
  <?php endif; ?>
  <?php if ($rating > 0 && $ratingCount > 0): ?>
  "aggregateRating": {
    "@type": "AggregateRating",
    "ratingValue": "<?=$rating?>",
    "reviewCount": "<?=$ratingCount?>"
  },
  <?php endif; ?>
  <?php if (!empty($additionalProperties)): ?>
  "additionalProperty": [
    <?php 
    $propOutput = array();
    foreach ($additionalProperties as $prop) {
        $propOutput[] = '{
      "@type": "PropertyValue",
      "name": "'.htmlspecialchars($prop['name'], ENT_QUOTES, 'UTF-8').'",
      "value": "'.htmlspecialchars($prop['value'], ENT_QUOTES, 'UTF-8').'"
    }';
    }
    echo implode(',', $propOutput);
    ?>
  ],
  <?php endif; ?>
  "offers": [
    <?php 
    if ($haveOffers) {
        // Выводим все варианты предложений
        $offerOutput = array();
        foreach ($arResult['OFFERS'] as $offer) {
            $offerPrice = $offer['ITEM_PRICES'][$offer['ITEM_PRICE_SELECTED']];
            $offerAvailability = ($offer['CAN_BUY'] && !empty($offer['PRODUCT']['QUANTITY'])) 
                ? 'InStock' 
                : 'OutOfStock';
            
            // SKU для предложения (вариант)
            $offerSku = $offer['ID'];
            
            $offerJson = '{
      "@type": "Offer",
      "url": "'.htmlspecialchars($offer['DETAIL_PAGE_URL'], ENT_QUOTES, 'UTF-8').'",
      "sku": "'.htmlspecialchars($offerSku, ENT_QUOTES, 'UTF-8').'",
      "price": "'.$offerPrice['RATIO_PRICE'].'",
      "priceCurrency": "'.$offerPrice['CURRENCY'].'",
      "availability": "https://schema.org/'.$offerAvailability.'",
      "priceValidUntil": "'.date('Y-m-d', strtotime('+30 days')).'"';
            
            // Если есть старая цена
            if (!empty($offerPrice['RATIO_BASE_PRICE']) && $offerPrice['RATIO_BASE_PRICE'] > $offerPrice['RATIO_PRICE']) {
                $offerJson .= ',
      "basePrice": "'.$offerPrice['RATIO_BASE_PRICE'].'"';
            }
            
            $offerJson .= '
    }';
            
            $offerOutput[] = $offerJson;
        }
        echo implode(',', $offerOutput);
    } else {
        // Одно предложение
        $priceValue = $price['RATIO_PRICE'];
        $basePriceValue = $price['RATIO_BASE_PRICE'];
        $currency = $price['CURRENCY'];
    ?>
    {
      "@type": "Offer",
      "url": "<?=htmlspecialchars($pageUrl, ENT_QUOTES, 'UTF-8')?>",
      <?php if (!empty($sku)): ?>
      "sku": "<?=htmlspecialchars($sku, ENT_QUOTES, 'UTF-8')?>",
      <?php endif; ?>
      "price": "<?=$priceValue?>",
      "priceCurrency": "<?=$currency?>",
      "availability": "https://schema.org/<?=$availability?>",
      "priceValidUntil": "<?=date('Y-m-d', strtotime('+30 days'))?>",
      <?php if (!empty($actualItem['PRODUCT']['QUANTITY'])): ?>
      "inventoryLevel": {
        "@type": "QuantitativeValue",
        "value": <?=(int)$actualItem['PRODUCT']['QUANTITY']?>
      }
      <?php endif; ?>
      <?php if ($basePriceValue > $priceValue): ?>
      ,
      "basePrice": "<?=$basePriceValue?>"
      <?php endif; ?>
    }
    <?php
    }
    ?>
  ]
}
</script>

<!-- ============================================================================
  МИКРОДАННЫЕ РАЗМЕТКИ (MICRODATA MARKUP) - ДОПОЛНИТЕЛЬНО
  Используется вместе с JSON-LD для лучшей поддержки поисковиками
============================================================================ -->
<div class="bx-catalog-element" id="<?=$itemIds['ID']?>" itemscope itemtype="https://schema.org/Product">
	<meta itemprop="name" content="<?=htmlspecialchars($name, ENT_QUOTES, 'UTF-8')?>" />
	<meta itemprop="description" content="<?=htmlspecialchars(!empty($arResult['PREVIEW_TEXT']) ? strip_tags($arResult['PREVIEW_TEXT']) : '', ENT_QUOTES, 'UTF-8')?>" />
	<meta itemprop="url" content="<?=htmlspecialchars($pageUrl, ENT_QUOTES, 'UTF-8')?>" />
	<?php if (!empty($mainImage)): ?>
	<meta itemprop="image" content="<?=htmlspecialchars($mainImage, ENT_QUOTES, 'UTF-8')?>" />
	<?php endif; ?>
	<?php if (!empty($brand)): ?>
	<meta itemprop="brand" content="<?=htmlspecialchars($brand, ENT_QUOTES, 'UTF-8')?>" />
	<?php endif; ?>
	<?php if (!empty($sku)): ?>
	<meta itemprop="sku" content="<?=htmlspecialchars($sku, ENT_QUOTES, 'UTF-8')?>" />
	<?php endif; ?>
	<meta itemprop="category" content="<?=htmlspecialchars($arResult['CATEGORY_PATH'], ENT_QUOTES, 'UTF-8')?>" />
	<?php foreach ($additionalProperties as $prop): ?>
	<meta itemprop="additionalProperty" content="<?=htmlspecialchars($prop['name'] . ': ' . $prop['value'], ENT_QUOTES, 'UTF-8')?>" />
	<?php endforeach; ?>
	
	<h1 class="title-section" itemprop="name"><?=htmlspecialchars($name, ENT_QUOTES, 'UTF-8')?></h1>
	
	<?
		$showOffersBlock = $haveOffers && !empty($arResult['OFFERS_PROP']);
		$mainBlockProperties = array_intersect_key($arResult['DISPLAY_PROPERTIES'], $arParams['MAIN_BLOCK_PROPERTY_CODE']);
		$showPropsBlock = !empty($mainBlockProperties) || $arResult['SHOW_OFFERS_PROPS'];
		$showBlockWithOffersAndProps = $showOffersBlock || $showPropsBlock;
	?>
	<div class="product-item-detail-slider-container" id="<?=$itemIds['BIG_SLIDER_ID']?>" style="display: none;">
		<div class="product-item-detail-slider-block" data-entity="images-slider-block">
			<span class="product-item-detail-slider-close" data-entity="close-popup"></span>
			<span class="product-item-detail-slider-left" data-entity="slider-control-left" style="display: none;"></span>
			<span class="product-item-detail-slider-right" data-entity="slider-control-right" style="display: none;"></span>
			<div class="product-item-detail-slider-images-container" data-entity="images-container"></div>
			<div class="product-item-detail-slider-controls-image  active" data-entity="slider-control" data-value="<?=$photo['ID']?>"></div>
		</div>
	</div>
	
	<div class="row">
		<div class="col-lg-4 col-md-6">
			<div class="item-product__top">
				<? if(!empty($arResult['PROPERTIES']['god']['VALUE'])){ ?>
					<div class="item-product__year"><span>Год</span> <span itemprop="productionDate"><?=$arResult['PROPERTIES']['god']['VALUE']?></span></div>
				<? } ?>
				<?php if($price['RATIO_PRICE'] < $price['RATIO_BASE_PRICE']){ ?>
					<div class="item-product__discount" itemprop="offers" itemscope itemtype="https://schema.org/Offer">
						-<?=number_format(($price['RATIO_BASE_PRICE'] - $price['RATIO_PRICE'])*100/$price['RATIO_BASE_PRICE'], 0, '', '')?>%
						<meta itemprop="basePrice" content="<?=$price['RATIO_BASE_PRICE']?>" />
						<meta itemprop="price" content="<?=$price['RATIO_PRICE']?>" />
						<meta itemprop="priceCurrency" content="<?=$price['CURRENCY']?>" />
					</div>
				<?php } ?>
			</div>
			<div class="card__image js-card-slider">
			<? foreach ($arResult['MORE_PHOTO'] as &$arOnePhoto){ ?>
				<div class="card__image--slide">
					<img src="<?=$arOnePhoto['SRC']?>" alt="<?=htmlspecialchars($alt, ENT_QUOTES, 'UTF-8')?>" itemprop="image">
				</div>
			<? } ?>
			</div>
		</div>
		<div class="col-lg-4 col-md-6 card__features">
			<?php
				if (!empty($arResult['DISPLAY_PROPERTIES'])){
					$list = CIBlockSection::GetNavChain($arResult['IBLOCK_ID'], $arResult['IBLOCK_SECTION_ID'], ['ID', 'NAME', 'DEPTH_LEVEL', 'CODE'], true);
					$firter_section = '';
					foreach($list as $elem){
						if($elem['DEPTH_LEVEL'] == 1){
							$firter_section = $elem['CODE'];
							break;
						}
					}
					
					$VARIATIONS = array(); $VOLUME_CURRENT = '';
					foreach ($arResult['DISPLAY_PROPERTIES'] as $property){
						
						if($property['CODE'] == 'VOLUME'){
							$VOLUME_CURRENT = $property['VALUE'];
						}
						if($property['CODE'] == 'VARIATIONS'){
							$VARIATIONS = $property['VALUE'];
							continue;
						}
						
						$property_labels = array(
							'FORTRESS' => '%',
							'VOLUME' => ' л',
						);
						$property_label = '';
						if(isset($property_labels[$property['CODE']])){
							$property_label = $property_labels[$property['CODE']];
						}

						if($property['PROPERTY_TYPE'] == 'N'){
							$href = '/catalog/'. $firter_section .'/filter/' . strtolower($property['CODE']) . '-from-' . $property['VALUE'] . '-to-' . $property['VALUE'] . '/apply/';
						}
						else{
							if($property['CODE'] == 'MANUFACTURER'){
								$href = '/manufacturer/' . $property['VALUE_XML_ID'] . '/';
							}
							else{
								$href = '/catalog/'. $firter_section .'/filter/' . strtolower($property['CODE']) . '-is-' . (is_array($property['VALUE_XML_ID']) ? implode('-or-', $property['VALUE_XML_ID']) : $property['VALUE_XML_ID']) . '/apply/';
							}
						}
			?>
			<a href="<?=$href?>" class="feature-product" itemprop="additionalProperty" itemscope itemtype="https://schema.org/PropertyValue">
				<p itemprop="name"><?=$property['NAME']?>:</p>
				<div>
				    <span itemprop="value"><?=(is_array($property['DISPLAY_VALUE']) ? implode('<br>', $property['DISPLAY_VALUE']) : $property['DISPLAY_VALUE'])?><?=$property_label?></span>
				</div>
			</a>
			<?
					}
					unset($property);
				}
			?>
			<?php
				if(!empty($VARIATIONS)){
					$res = CIBlockElement::GetList(
						array(),
						array('ID' => $VARIATIONS, "ACTIVE"=>"Y"),
						false,
						false,
						array('*', 'PROPERTY_VOLUME', 'CATALOG_GROUP_2')
					);
					$amount = '';
					$rsStore = CCatalogStoreProduct::GetList(array(), array('PRODUCT_ID' => $arResult['ID']), false, false, array('AMOUNT'));
					while($arStore = $rsStore->Fetch()){
						if($arStore['AMOUNT']) $amount = 'amount';
					}
			?>
			<div class="card__variations">
				<ul>
					<li>
						<a class="current <?=$amount?>">
							<span><?=$VOLUME_CURRENT?> л</span>
							<span>
								<?php if($actualItem['CAN_BUY']){ ?>
								<span itemprop="offers" itemscope itemtype="https://schema.org/Offer">
									<span itemprop="price" content="<?=$price['RATIO_PRICE']?>"><?=$price['PRINT_RATIO_PRICE']?></span>
									<meta itemprop="priceCurrency" content="<?=$price['CURRENCY']?>" />
									<meta itemprop="availability" content="https://schema.org/<?=$availability?>" />
								</span>
								<? }else{ ?>
								Нет в наличии
								<? } ?>
							</span>
						</a>
					</li>
			<?
					while($ar_fields = $res->GetNext()){
						$amount = '';
						$rsStore = CCatalogStoreProduct::GetList(array(), array('PRODUCT_ID' => $ar_fields["ID"]), false, false, array('AMOUNT'));
						while($arStore = $rsStore->Fetch()){
							if($arStore['AMOUNT']) $amount = 'amount';
						}
			?>
					<li>
						<a href="<?=$ar_fields['DETAIL_PAGE_URL']?>" class="<?=$amount?>">
							<span><?=$ar_fields['PROPERTY_VOLUME_VALUE']?> л</span>
							<span>
								<?php if(!empty($amount)){ ?>
								<?=CurrencyFormat($ar_fields['CATALOG_PRICE_2'], 'RUB');?>
								<? }else{ ?>
								Ожидаем поступление
								<? } ?>
							</span>
						</a>
					</li>
			<?php
					}
			?>
				</ul>
			</div>
			<?
				}
			?>
			<div class="card__center">
			<? if($actualItem['CAN_BUY']){ ?>
			    <div>
					<?php if($price['RATIO_PRICE'] < $price['RATIO_BASE_PRICE']){ ?>
						<div class="card__oldprice" itemprop="basePrice"><?=$price['RATIO_BASE_PRICE']?></div>
					<? } ?>
    				<div class="card__price" id="<?=$itemIds['PRICE_ID']?>" itemprop="price" content="<?=$price['RATIO_PRICE']?>">
    					<?=$price['PRINT_RATIO_PRICE']?>
    				</div>
    				<meta itemprop="priceCurrency" content="<?=$price['CURRENCY']?>" />
    				<meta itemprop="availability" content="https://schema.org/<?=$availability?>" />
			    </div>
				<div class="quantity">
					<div class="quantity-button quantity-down">–</div>
					<input type="number" value="<?=$price['MIN_QUANTITY']?>" id="<?=$itemIds['QUANTITY_ID']?>">
					<div class="quantity-button quantity-up">+</div>
				</div>
			<? }else{ ?>
				<div class="card__price <?=($actualItem['CAN_BUY'] ? '' : 'item-product__price-not_available')?>" id="<?=$itemIds['PRICE']?>">
					Нет в наличии
				</div>
				<meta itemprop="availability" content="https://schema.org/OutOfStock" />
			<? } ?>
			</div>
			<div class="row">
			<div class="col-xm-10">
			<?php if($actualItem['CAN_BUY']){ ?>
			<?php
				$BasketItems = array(); // «в корзине» отмечает footer.php: шаблон кешируется для всех
				$btn_class = ''; $btn_name = 'Забронировать по этой цене';
				if(isset($BasketItems[$arResult['ID']])){
					$btn_name = 'Добавлен в корзину';
					$btn_class = 'is-card';
				}
			?>
				<div class="btn__wrap btn__wrap--shadowed" id="<?=$itemIds['BASKET_ACTIONS_ID']?>">
					<a class="btn btn--shadowed btn-main <?=$btn_class?> btn-add-cart" data-pid="<?=(int)$arResult['ID']?>" id="<?=$itemIds['ADD_BASKET_LINK']?>" href="javascript:void(0);"><?=$btn_name?></a>
				</div>
			<?php }else{ ?>
				<div class="btn__wrap btn__wrap--shadowed">
					<a class="btn btn--shadowed btn-main no-fancybox" nohref="#modal-order-later" service="<?=htmlspecialchars(strip_tags($name))?>">Ожидаем поступление</a>
				</div>
			<?php } ?>
		</div>
		<div class="col-sm-2">
			<script src="https://yastatic.net/share2/share.js" async></script>
			<div class="ya-share2" data-curtain data-shape="round" data-limit="0" data-more-button-type="short" data-services="vkontakte,telegram,viber,whatsapp"></div>
		</div>
			</div>
		</div>
		<div class="col-lg-4">
			<div class="card-info">
				<?php
					$APPLICATION->IncludeComponent('bitrix:catalog.store.amount', '', array(
							'ELEMENT_ID' => $arResult['ID'],
							'ELEMENT_IBLOCK_ID' => $arResult['IBLOCK_ID'],
							'STORE_PATH' => $arParams['STORE_PATH'],
							'CACHE_TYPE' => 'N',
							'CACHE_TIME' => '36000',
							'MAIN_TITLE' => $arParams['MAIN_TITLE'],
							'USE_MIN_AMOUNT' =>  $arParams['USE_MIN_AMOUNT'],
							'MIN_AMOUNT' => $arParams['MIN_AMOUNT'],
							'SHOW_EMPTY_STORE' => 'Y',
							'SHOW_GENERAL_STORE_INFORMATION' => $arParams['SHOW_GENERAL_STORE_INFORMATION'],
							'USER_FIELDS' => $arParams['USER_FIELDS'],
							'FIELDS' => $arParams['FIELDS']
						),
						$component,
						array('HIDE_ICONS' => 'Y')
					);
				?>
			</div>
		</div>
	</div>
	<ul class="tabs-card">
		<li class="active"><a href="#tab_card1">Описание</a></li>
		<li><a href="#tab_card2">Отзывы</a></li>
	</ul>
	<div class="tab-container-card">
		<div class="tab-pane-card" id="tab_card1">
			<div itemprop="description">
				<?=$arResult['~DETAIL_TEXT']?>
			</div>
            <br><br>
            <p style="display: none;">
                <a href="<?= $arResult['SECTION_URL_FROM_CANONICAL'] ?>"
                   title="Купить элитное <?= $arResult['SECTION']['NAME'] ?> в Симферополе">
                    <strong>Больше товаров вы можете увидеть в <?= $arResult['SECTION_URL_FROM_CANONICAL_NAME'] ?></strong>
                </a>
            </p>
		</div>
		<div class="tab-pane-card" id="tab_card2">
		<?php
			if ($arParams['USE_COMMENTS'] === 'Y'){
				$componentCommentsParams = array(
					'ELEMENT_ID' => $arResult['ID'],
					'ELEMENT_CODE' => '',
					'IBLOCK_ID' => $arParams['IBLOCK_ID'],
					'SHOW_DEACTIVATED' => $arParams['SHOW_DEACTIVATED'],
					'URL_TO_COMMENT' => '',
					'WIDTH' => '',
					'COMMENTS_COUNT' => '5',
					'BLOG_USE' => $arParams['BLOG_USE'],
					'FB_USE' => $arParams['FB_USE'],
					'FB_APP_ID' => $arParams['FB_APP_ID'],
					'VK_USE' => $arParams['VK_USE'],
					'VK_API_ID' => $arParams['VK_API_ID'],
					'CACHE_TYPE' => $arParams['CACHE_TYPE'],
					'CACHE_TIME' => $arParams['CACHE_TIME'],
					'CACHE_GROUPS' => $arParams['CACHE_GROUPS'],
					'BLOG_TITLE' => '',
					'BLOG_URL' => $arParams['BLOG_URL'],
					'PATH_TO_SMILE' => '',
					'EMAIL_NOTIFY' => $arParams['BLOG_EMAIL_NOTIFY'],
					'AJAX_POST' => 'Y',
					'SHOW_SPAM' => 'Y',
					'SHOW_RATING' => 'N',
					'FB_TITLE' => '',
					'FB_USER_ADMIN_ID' => '',
					'FB_COLORSCHEME' => 'light',
					'FB_ORDER_BY' => 'reverse_time',
					'VK_TITLE' => '',
					'TEMPLATE_THEME' => $arParams['~TEMPLATE_THEME']
				);
				if(isset($arParams["USER_CONSENT"]))
					$componentCommentsParams["USER_CONSENT"] = $arParams["USER_CONSENT"];
				if(isset($arParams["USER_CONSENT_ID"]))
					$componentCommentsParams["USER_CONSENT_ID"] = $arParams["USER_CONSENT_ID"];
				if(isset($arParams["USER_CONSENT_IS_CHECKED"]))
					$componentCommentsParams["USER_CONSENT_IS_CHECKED"] = $arParams["USER_CONSENT_IS_CHECKED"];
				if(isset($arParams["USER_CONSENT_IS_LOADED"]))
					$componentCommentsParams["USER_CONSENT_IS_LOADED"] = $arParams["USER_CONSENT_IS_LOADED"];
				$APPLICATION->IncludeComponent(
					'bitrix:catalog.comments',
					'',
					$componentCommentsParams,
					$component,
					array('HIDE_ICONS' => 'Y')
				);
			}
		?>
		</div>
	</div>

	<?
	if ($haveOffers)
	{
		$offerIds = array();
		$offerCodes = array();

		$useRatio = $arParams['USE_RATIO_IN_RANGES'] === 'Y';

		foreach ($arResult['JS_OFFERS'] as $ind => &$jsOffer)
		{
			$offerIds[] = (int)$jsOffer['ID'];
			$offerCodes[] = $jsOffer['CODE'];

			$fullOffer = $arResult['OFFERS'][$ind];
			$measureName = $fullOffer['ITEM_MEASURE']['TITLE'];

			$strAllProps = '';
			$strMainProps = '';
			$strPriceRangesRatio = '';
			$strPriceRanges = '';

			if ($arResult['SHOW_OFFERS_PROPS'])
			{
				if (!empty($jsOffer['DISPLAY_PROPERTIES']))
				{
					foreach ($jsOffer['DISPLAY_PROPERTIES'] as $property)
					{
						$current = '<li class="product-item-detail-properties-item">
					<span class="product-item-detail-properties-name">'.$property['NAME'].'</span>
					<span class="product-item-detail-properties-dots"></span>
					<span class="product-item-detail-properties-value">'.(
							is_array($property['VALUE'])
								? implode(' / ', $property['VALUE'])
								: $property['VALUE']
							).'</span></li>';
						$strAllProps .= $current;

						if (isset($arParams['MAIN_BLOCK_OFFERS_PROPERTY_CODE'][$property['CODE']]))
						{
							$strMainProps .= $current;
						}
					}

					unset($current);
				}
			}

			if ($arParams['USE_PRICE_COUNT'] && count($jsOffer['ITEM_QUANTITY_RANGES']) > 1)
			{
				$strPriceRangesRatio = '('.Loc::getMessage(
						'CT_BCE_CATALOG_RATIO_PRICE',
						array('#RATIO#' => ($useRatio
								? $fullOffer['ITEM_MEASURE_RATIOS'][$fullOffer['ITEM_MEASURE_RATIO_SELECTED']]['RATIO']
								: '1'
							).' '.$measureName)
					).')';

				foreach ($jsOffer['ITEM_QUANTITY_RANGES'] as $range)
				{
					if ($range['HASH'] !== 'ZERO-INF')
					{
						$itemPrice = false;

						foreach ($jsOffer['ITEM_PRICES'] as $itemPrice)
						{
							if ($itemPrice['QUANTITY_HASH'] === $range['HASH'])
							{
								break;
							}
						}

						if ($itemPrice)
						{
							$strPriceRanges .= '<dt>'.Loc::getMessage(
									'CT_BCE_CATALOG_RANGE_FROM',
									array('#FROM#' => $range['SORT_FROM'].' '.$measureName)
								).' ';

							if (is_infinite($range['SORT_TO']))
							{
								$strPriceRanges .= Loc::getMessage('CT_BCE_CATALOG_RANGE_MORE');
							}
							else
							{
								$strPriceRanges .= Loc::getMessage(
									'CT_BCE_CATALOG_RANGE_TO',
									array('#TO#' => $range['SORT_TO'].' '.$measureName)
								);
							}

							$strPriceRanges .= '</dt><dd>'.($useRatio ? $itemPrice['PRINT_RATIO_PRICE'] : $itemPrice['PRINT_PRICE']).'</dd>';
						}
					}
				}

				unset($range, $itemPrice);
			}

			$jsOffer['DISPLAY_PROPERTIES'] = $strAllProps;
			$jsOffer['DISPLAY_PROPERTIES_MAIN_BLOCK'] = $strMainProps;
			$jsOffer['PRICE_RANGES_RATIO_HTML'] = $strPriceRangesRatio;
			$jsOffer['PRICE_RANGES_HTML'] = $strPriceRanges;
		}

		$templateData['OFFER_IDS'] = $offerIds;
		$templateData['OFFER_CODES'] = $offerCodes;
		unset($jsOffer, $strAllProps, $strMainProps, $strPriceRanges, $strPriceRangesRatio, $useRatio);

		$jsParams = array(
			'CONFIG' => array(
				'USE_CATALOG' => $arResult['CATALOG'],
				'SHOW_QUANTITY' => $arParams['USE_PRODUCT_QUANTITY'],
				'SHOW_PRICE' => true,
				'SHOW_DISCOUNT_PERCENT' => $arParams['SHOW_DISCOUNT_PERCENT'] === 'Y',
				'SHOW_OLD_PRICE' => $arParams['SHOW_OLD_PRICE'] === 'Y',
				'USE_PRICE_COUNT' => $arParams['USE_PRICE_COUNT'],
				'DISPLAY_COMPARE' => $arParams['DISPLAY_COMPARE'],
				'SHOW_SKU_PROPS' => $arResult['SHOW_OFFERS_PROPS'],
				'OFFER_GROUP' => $arResult['OFFER_GROUP'],
				'MAIN_PICTURE_MODE' => $arParams['DETAIL_PICTURE_MODE'],
				'ADD_TO_BASKET_ACTION' => $arParams['ADD_TO_BASKET_ACTION'],
				'SHOW_CLOSE_POPUP' => $arParams['SHOW_CLOSE_POPUP'] === 'Y',
				'SHOW_MAX_QUANTITY' => $arParams['SHOW_MAX_QUANTITY'],
				'RELATIVE_QUANTITY_FACTOR' => $arParams['RELATIVE_QUANTITY_FACTOR'],
				'TEMPLATE_THEME' => $arParams['TEMPLATE_THEME'],
				'USE_STICKERS' => true,
				'USE_SUBSCRIBE' => $showSubscribe,
				'SHOW_SLIDER' => $arParams['SHOW_SLIDER'],
				'SLIDER_INTERVAL' => $arParams['SLIDER_INTERVAL'],
				'ALT' => $alt,
				'TITLE' => $title,
				'MAGNIFIER_ZOOM_PERCENT' => 200,
				'USE_ENHANCED_ECOMMERCE' => $arParams['USE_ENHANCED_ECOMMERCE'],
				'DATA_LAYER_NAME' => $arParams['DATA_LAYER_NAME'],
				'BRAND_PROPERTY' => !empty($arResult['DISPLAY_PROPERTIES'][$arParams['BRAND_PROPERTY']])
					? $arResult['DISPLAY_PROPERTIES'][$arParams['BRAND_PROPERTY']]['DISPLAY_VALUE']
					: null
			),
			'PRODUCT_TYPE' => $arResult['PRODUCT']['TYPE'],
			'VISUAL' => $itemIds,
			'DEFAULT_PICTURE' => array(
				'PREVIEW_PICTURE' => $arResult['DEFAULT_PICTURE'],
				'DETAIL_PICTURE' => $arResult['DEFAULT_PICTURE']
			),
			'PRODUCT' => array(
				'ID' => $arResult['ID'],
				'ACTIVE' => $arResult['ACTIVE'],
				'NAME' => $arResult['~NAME'],
				'CATEGORY' => $arResult['CATEGORY_PATH']
			),
			'BASKET' => array(
				'QUANTITY' => $arParams['PRODUCT_QUANTITY_VARIABLE'],
				'BASKET_URL' => $arParams['BASKET_URL'],
				'SKU_PROPS' => $arResult['OFFERS_PROP_CODES'],
				'ADD_URL_TEMPLATE' => $arResult['~ADD_URL_TEMPLATE'],
				'BUY_URL_TEMPLATE' => $arResult['~BUY_URL_TEMPLATE']
			),
			'OFFERS' => $arResult['JS_OFFERS'],
			'OFFER_SELECTED' => $arResult['OFFERS_SELECTED'],
			'TREE_PROPS' => $skuProps
		);
	}
	else
	{
		$emptyProductProperties = empty($arResult['PRODUCT_PROPERTIES']);
		if ($arParams['ADD_PROPERTIES_TO_BASKET'] === 'Y' && !$emptyProductProperties)
		{
			?>
			<div id="<?=$itemIds['BASKET_PROP_DIV']?>" style="display: none;">
				<?
				if (!empty($arResult['PRODUCT_PROPERTIES_FILL']))
				{
					foreach ($arResult['PRODUCT_PROPERTIES_FILL'] as $propId => $propInfo)
					{
						?>
						<input type="hidden" name="<?=$arParams['PRODUCT_PROPS_VARIABLE']?>[<?=$propId?>]" value="<?=htmlspecialcharsbx($propInfo['ID'])?>">
						<?
						unset($arResult['PRODUCT_PROPERTIES'][$propId]);
					}
				}

				$emptyProductProperties = empty($arResult['PRODUCT_PROPERTIES']);
				if (!$emptyProductProperties)
				{
					?>
					<table>
						<?
						foreach ($arResult['PRODUCT_PROPERTIES'] as $propId => $propInfo)
						{
							?>
							<tr>
								<td><?=$arResult['PROPERTIES'][$propId]['NAME']?></td>
								<td>
									<?
									if (
										$arResult['PROPERTIES'][$propId]['PROPERTY_TYPE'] === 'L'
										&& $arResult['PROPERTIES'][$propId]['LIST_TYPE'] === 'C'
									)
									{
										foreach ($propInfo['VALUES'] as $valueId => $value)
										{
											?>
											<label>
												<input type="radio" name="<?=$arParams['PRODUCT_PROPS_VARIABLE']?>[<?=$propId?>]"
													value="<?=$valueId?>" <?=($valueId == $propInfo['SELECTED'] ? '"checked"' : '')?>>
												<?=$value?>
											</label>
											<br>
											<?
										}
									}
									else
									{
										?>
										<select name="<?=$arParams['PRODUCT_PROPS_VARIABLE']?>[<?=$propId?>]">
											<?
											foreach ($propInfo['VALUES'] as $valueId => $value)
											{
												?>
												<option value="<?=$valueId?>" <?=($valueId == $propInfo['SELECTED'] ? '"selected"' : '')?>>
													<?=$value?>
												</option>
												<?
											}
											?>
										</select>
										<?
									}
									?>
								</td>
							</tr>
							<?
						}
						?>
					</table>
					<?
				}
				?>
			</div>
			<?
		}

		$jsParams = array(
			'CONFIG' => array(
				'USE_CATALOG' => $arResult['CATALOG'],
				'SHOW_QUANTITY' => $arParams['USE_PRODUCT_QUANTITY'],
				'SHOW_PRICE' => !empty($arResult['ITEM_PRICES']),
				'SHOW_DISCOUNT_PERCENT' => $arParams['SHOW_DISCOUNT_PERCENT'] === 'Y',
				'SHOW_OLD_PRICE' => $arParams['SHOW_OLD_PRICE'] === 'Y',
				'USE_PRICE_COUNT' => $arParams['USE_PRICE_COUNT'],
				'DISPLAY_COMPARE' => $arParams['DISPLAY_COMPARE'],
				'MAIN_PICTURE_MODE' => $arParams['DETAIL_PICTURE_MODE'],
				'ADD_TO_BASKET_ACTION' => $arParams['ADD_TO_BASKET_ACTION'],
				'SHOW_CLOSE_POPUP' => $arParams['SHOW_CLOSE_POPUP'] === 'Y',
				'SHOW_MAX_QUANTITY' => $arParams['SHOW_MAX_QUANTITY'],
				'RELATIVE_QUANTITY_FACTOR' => $arParams['RELATIVE_QUANTITY_FACTOR'],
				'TEMPLATE_THEME' => $arParams['TEMPLATE_THEME'],
				'USE_STICKERS' => true,
				'USE_SUBSCRIBE' => $showSubscribe,
				'SHOW_SLIDER' => $arParams['SHOW_SLIDER'],
				'SLIDER_INTERVAL' => $arParams['SLIDER_INTERVAL'],
				'ALT' => $alt,
				'TITLE' => $title,
				'MAGNIFIER_ZOOM_PERCENT' => 200,
				'USE_ENHANCED_ECOMMERCE' => $arParams['USE_ENHANCED_ECOMMERCE'],
				'DATA_LAYER_NAME' => $arParams['DATA_LAYER_NAME'],
				'BRAND_PROPERTY' => !empty($arResult['DISPLAY_PROPERTIES'][$arParams['BRAND_PROPERTY']])
					? $arResult['DISPLAY_PROPERTIES'][$arParams['BRAND_PROPERTY']]['DISPLAY_VALUE']
					: null
			),
			'VISUAL' => $itemIds,
			'PRODUCT_TYPE' => $arResult['PRODUCT']['TYPE'],
			'PRODUCT' => array(
				'ID' => $arResult['ID'],
				'ACTIVE' => $arResult['ACTIVE'],
				'PICT' => reset($arResult['MORE_PHOTO']),
				'NAME' => $arResult['~NAME'],
				'SUBSCRIPTION' => true,
				'ITEM_PRICE_MODE' => $arResult['ITEM_PRICE_MODE'],
				'ITEM_PRICES' => $arResult['ITEM_PRICES'],
				'ITEM_PRICE_SELECTED' => $arResult['ITEM_PRICE_SELECTED'],
				'ITEM_QUANTITY_RANGES' => $arResult['ITEM_QUANTITY_RANGES'],
				'ITEM_QUANTITY_RANGE_SELECTED' => $arResult['ITEM_QUANTITY_RANGE_SELECTED'],
				'ITEM_MEASURE_RATIOS' => $arResult['ITEM_MEASURE_RATIOS'],
				'ITEM_MEASURE_RATIO_SELECTED' => $arResult['ITEM_MEASURE_RATIO_SELECTED'],
				'SLIDER_COUNT' => $arResult['MORE_PHOTO_COUNT'],
				'SLIDER' => $arResult['MORE_PHOTO'],
				'CAN_BUY' => $arResult['CAN_BUY'],
				'CHECK_QUANTITY' => $arResult['CHECK_QUANTITY'],
				'QUANTITY_FLOAT' => is_float($arResult['ITEM_MEASURE_RATIOS'][$arResult['ITEM_MEASURE_RATIO_SELECTED']]['RATIO']),
				'MAX_QUANTITY' => $arResult['PRODUCT']['QUANTITY'],
				'STEP_QUANTITY' => $arResult['ITEM_MEASURE_RATIOS'][$arResult['ITEM_MEASURE_RATIO_SELECTED']]['RATIO'],
				'CATEGORY' => $arResult['CATEGORY_PATH']
			),
			'BASKET' => array(
				'ADD_PROPS' => $arParams['ADD_PROPERTIES_TO_BASKET'] === 'Y',
				'QUANTITY' => $arParams['PRODUCT_QUANTITY_VARIABLE'],
				'PROPS' => $arParams['PRODUCT_PROPS_VARIABLE'],
				'EMPTY_PROPS' => $emptyProductProperties,
				'BASKET_URL' => $arParams['BASKET_URL'],
				'ADD_URL_TEMPLATE' => $arResult['~ADD_URL_TEMPLATE'],
				'BUY_URL_TEMPLATE' => $arResult['~BUY_URL_TEMPLATE']
			)
		);
		unset($emptyProductProperties);
	}

	if ($arParams['DISPLAY_COMPARE'])
	{
		$jsParams['COMPARE'] = array(
			'COMPARE_URL_TEMPLATE' => $arResult['~COMPARE_URL_TEMPLATE'],
			'COMPARE_DELETE_URL_TEMPLATE' => $arResult['~COMPARE_DELETE_URL_TEMPLATE'],
			'COMPARE_PATH' => $arParams['COMPARE_PATH']
		);
	}
	?>

</div>

<script>
	BX.message({
		ECONOMY_INFO_MESSAGE: '<?=GetMessageJS('CT_BCE_CATALOG_ECONOMY_INFO2')?>',
		TITLE_ERROR: '<?=GetMessageJS('CT_BCE_CATALOG_TITLE_ERROR')?>',
		TITLE_BASKET_PROPS: '<?=GetMessageJS('CT_BCE_CATALOG_TITLE_BASKET_PROPS')?>',
		BASKET_UNKNOWN_ERROR: '<?=GetMessageJS('CT_BCE_CATALOG_BASKET_UNKNOWN_ERROR')?>',
		BTN_SEND_PROPS: '<?=GetMessageJS('CT_BCE_CATALOG_BTN_SEND_PROPS')?>',
		BTN_MESSAGE_BASKET_REDIRECT: '<?=GetMessageJS('CT_BCE_CATALOG_BTN_MESSAGE_BASKET_REDIRECT')?>',
		BTN_MESSAGE_CLOSE: '<?=GetMessageJS('CT_BCE_CATALOG_BTN_MESSAGE_CLOSE')?>',
		BTN_MESSAGE_CLOSE_POPUP: '<?=GetMessageJS('CT_BCE_CATALOG_BTN_MESSAGE_CLOSE_POPUP')?>',
		TITLE_SUCCESSFUL: '<?=GetMessageJS('CT_BCE_CATALOG_ADD_TO_BASKET_OK')?>',
		COMPARE_MESSAGE_OK: '<?=GetMessageJS('CT_BCE_CATALOG_MESS_COMPARE_OK')?>',
		COMPARE_UNKNOWN_ERROR: '<?=GetMessageJS('CT_BCE_CATALOG_MESS_COMPARE_UNKNOWN_ERROR')?>',
		COMPARE_TITLE: '<?=GetMessageJS('CT_BCE_CATALOG_MESS_COMPARE_TITLE')?>',
		BTN_MESSAGE_COMPARE_REDIRECT: '<?=GetMessageJS('CT_BCE_CATALOG_BTN_MESSAGE_COMPARE_REDIRECT')?>',
		PRODUCT_GIFT_LABEL: '<?=GetMessageJS('CT_BCE_CATALOG_PRODUCT_GIFT_LABEL')?>',
		PRICE_TOTAL_PREFIX: '<?=GetMessageJS('CT_BCE_CATALOG_MESS_PRICE_TOTAL_PREFIX')?>',
		RELATIVE_QUANTITY_MANY: '<?=CUtil::JSEscape($arParams['MESS_RELATIVE_QUANTITY_MANY'])?>',
		RELATIVE_QUANTITY_FEW: '<?=CUtil::JSEscape($arParams['MESS_RELATIVE_QUANTITY_FEW'])?>',
		SITE_ID: '<?=CUtil::JSEscape($component->getSiteId())?>'
	});

	var <?=$obName?> = new JCCatalogElement(<?=CUtil::PhpToJSObject($jsParams, false, true)?>);
</script>
<?
unset($actualItem, $itemIds, $jsParams);
?>