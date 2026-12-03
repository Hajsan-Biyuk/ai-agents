<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Localization\Loc;

// === RAL COLORS INCLUDE + HELPERS ===
include $_SERVER['DOCUMENT_ROOT'].'/include/ral_colors.php';

if (!function_exists('ygp_contrast_color')) {
    function ygp_contrast_color(string $hex): string {
        $h = ltrim($hex, '#');
        if (strlen($h) === 3) { $h = $h[0].$h[0].$h[1].$h[1].$h[2].$h[2]; }
        $r = hexdec(substr($h, 0, 2));
        $g = hexdec(substr($h, 2, 2));
        $b = hexdec(substr($h, 4, 2));
        $yiq = (($r*299)+($g*587)+($b*114))/1000;
        return ($yiq >= 128) ? '#000' : '#fff';
    }
}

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
$price = $actualItem['ITEM_PRICES'][$actualItem['ITEM_PRICE_SELECTED']];
$measureRatio = $actualItem['ITEM_MEASURE_RATIOS'][$actualItem['ITEM_MEASURE_RATIO_SELECTED']]['RATIO'];
$showDiscount = $price['PERCENT'] > 0;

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
$detailTextForMobile = preg_replace('/<h2\b[^>]*>.*?<\/h2>/isu', '', (string)$arResult['DETAIL_TEXT']);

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
?>
<?
	if(empty($arResult['MORE_PHOTO'][0])){
		$arResult['MORE_PHOTO'] = [['SRC' => TMPL_URL . '/img/no_photo.png']];
	}
	$canonicalHost = 'https://ug-profile.ru';
	$schemaImageSrc = (string)($arResult['MORE_PHOTO'][0]['SRC'] ?? '');
	if ($schemaImageSrc !== '' && strpos($schemaImageSrc, 'http') !== 0) {
		$schemaImageSrc = $canonicalHost . $schemaImageSrc;
	}
	$schemaProductUrl = $canonicalHost . $APPLICATION->GetCurPage(false);
?>
<section class="bread-sect">
	<div class="container"><?$APPLICATION->IncludeComponent("bitrix:breadcrumb", "bootstrap_v4", ["PATH" => "", "SITE_ID" => "s1", "START_FROM" => "0"]);?></div>
</section>
<section class="page-card" id="<?=$itemIds['ID']?>" itemscope itemtype="http://schema.org/Product" product_id="<?=$arResult['ID']?>">
<meta itemprop="name" content="<?=htmlspecialchars($name)?>" />
<meta itemprop="category" content="<?=$arResult['CATEGORY_PATH']?>" />

  <meta itemprop="description" content="<?=htmlspecialchars(strip_tags($arResult['DETAIL_TEXT']))?>" />
  <?php if ($schemaImageSrc !== ''): ?>
    <link itemprop="image" href="<?=htmlspecialchars($schemaImageSrc)?>" />
  <?php endif; ?>
  <div itemprop="offers" itemscope itemtype="http://schema.org/Offer">
    <meta itemprop="priceCurrency" content="<?=htmlspecialchars($price['CURRENCY'])?>" />
    <meta itemprop="price" content="<?=floatval($price['RATIO_PRICE'])?>" />
 	<meta itemprop="priceValidUntil" content="<?=date('Y-m-d', strtotime('+1 month'))?>" />
    <meta itemprop="availability" content="http://schema.org/<?=($actualItem['CAN_BUY'] ? 'InStock' : 'OutOfStock')?>" />
    <link itemprop="url" href="<?=htmlspecialchars($schemaProductUrl)?>" />
  </div>
	<div class="container">

		<h1 class="title-main"><?=$name?></h1>
		<div class="row">
			<div class="col-lg-5">
				<div class="wrap-slider-card">
					<div class="badges">
						<?/*?><div class="badges__item">ХИТ ПРОДАЖ</div><?*/?>
					</div>
					<ul class="slider-for">
					<?
						if(!empty($arResult['MORE_PHOTO'])){
							foreach ($arResult['MORE_PHOTO'] as $key => $photo){
					?>
						<li>
							<a href="<?=$photo['SRC']?>" class="slider-for__item fancybox" data-fancybox="for">
								<img src="<?=$photo['SRC']?>" alt="<?=$alt?>" title="<?=$title?>">
							</a>
						</li>
					<?
							}
						}
					?>
					</ul>
					<ul class="slider-nav">
					<?
						if(!empty($arResult['MORE_PHOTO'])){
							foreach ($arResult['MORE_PHOTO'] as $key => $photo){
					?>
						<li>
							<div class="slider-nav__item">
								<img src="<?=$photo['SRC']?>" alt="<?=$alt?>" title="<?=$title?>">
							</div>
						</li>
					<?
							}
						}
					?>
					</ul>
				</div>
				<div class="hidden-mob">
					<ul class="tabs">
						<li class="active"><a href="#tab_card1">Описание</a></li>
						<li><a href="#tab_card2">Оплата и доставка</a></li>
					</ul>
					<div class="tab-container">
						<div class="tab-pane" id="tab_card1">
							<?=$arResult['DETAIL_TEXT']?>
						</div>
						<div class="tab-pane" id="tab_card2">
							<?$APPLICATION->IncludeComponent("bitrix:main.include", "", ["AREA_FILE_SHOW" => "file", "PATH" => SITE_DIR."include/card-tab-delivery.php"], false, ['HIDE_ICONS' => 'N']);?>
						</div>
					</div>
				</div>
			</div>
			<div class="col-lg-7">
				<?php if ($haveOffers && !empty($arResult['OFFERS_PROP'])){ ?>
						<div class="card-content offersblock_tree" id="<?=$itemIds['TREE_ID']?>">
							<h2>Характеристики <?=$name?></h2>
							<div class="wrapper-items-card">
    <?php
    foreach ($arResult['SKU_PROPS'] as $skuProperty){
        if(!isset($arResult['OFFERS_PROP'][$skuProperty['CODE']])) continue;
        $propertyId = $skuProperty['ID'];
        $skuProps[] = array(
            'ID' => $propertyId,
            'SHOW_MODE' => $skuProperty['SHOW_MODE'],
            'VALUES' => $skuProperty['VALUES'],
            'VALUES_COUNT' => $skuProperty['VALUES_COUNT']
        );
    ?>
        <div class="card-content__item" data-entity="sku-line-block">
            <div class="card-content__title"><?=mb_strtolower(htmlspecialcharsEx($skuProperty['NAME']))?>:</div>
            <ul class="wrap-checks wrap-checks_card">
            <?php
            foreach ($skuProperty['VALUES'] as &$value){
                $value['NAME'] = htmlspecialcharsbx($value['NAME']);
                $colorHex = '';
                $textColor = '#000';
				$colorTitle = $value['NAME'];

                // Только для свойства Цвет RAL (TSVET_RAL)
                if ($skuProperty['CODE'] === 'TSVET_RAL') {
                    $ralCode = null;

                    if (!empty($value['XML_ID']) && preg_match('/\b(\d{4})\b/', (string)$value['XML_ID'], $m)) {
                        $ralCode = $m[1];
                    } elseif (preg_match('/\b(\d{4})\b/', (string)$value['NAME'], $m)) {
                        $ralCode = $m[1];
                    }

                    if ($ralCode && !empty($ralColors[$ralCode])) {
                        $colorHex = $ralColors[$ralCode]['hex'];
                        $textColor = ygp_contrast_color($colorHex);
						$colorTitle = $ralColors[$ralCode]['name'];
                    }
                }
            ?>
                <li class="item-check item-check_card"
   					 title="<?=$colorTitle?>"
                    data-treevalue="<?=$propertyId?>_<?=$value['ID']?>"
                    data-onevalue="<?=$value['ID']?>">
                    <label>
                        <span class="item-check__content"
                              <?php if ($colorHex): ?>
                                  style="background-color: <?=$colorHex?>; color: <?=$textColor?>; padding:3px 6px; border-radius:4px; display:inline-block;"
                              <?php endif; ?>>
                            <?=$value['NAME']?>
                        </span>
                    </label>
                </li>
            <?php } ?>
            </ul>
        </div>
    <?php } ?>
</div>
							<script>
								window.JS_OFFERS = <?=CUtil::PhpToJSObject($arResult['JS_OFFERS'], false, true)?>;
								window.JS_TREE_PROPS = <?=CUtil::PhpToJSObject($skuProps, false, true)?>;
								//window.JS_XXX = <?//=CUtil::PhpToJSObject($arResult['OFFERS'], false, true)?>;
							</script>
							<?/*?>
							<div class="card-content__item">
								<div class="card-content__title">Цвет:</div>
								<div class="wrap-colors">
									<div class="item-color">
										<label>
											<input type="radio" name="color"/>
											<span class="item-color__value" style="background: #dec986;"></span>
										</label>
									</div>
									<div class="item-color">
										<label>
											<input type="radio" name="color"/>
											<span class="item-color__value" style="background: #f3e8c3;"></span>
										</label>
									</div>
									<div class="item-color">
										<label>
											<input type="radio" name="color"/>
											<span class="item-color__value" style="background: #65171d;"></span>
										</label>
									</div>
									<div class="item-color">
										<label>
											<input type="radio" name="color"/>
											<span class="item-color__value" style="background: #004132;"></span>
										</label>
									</div>
									<div class="item-color">
										<label>
											<input type="radio" name="color"/>
											<span class="item-color__value" style="background: #5a1e0e;"></span>
										</label>
									</div>
									<div class="item-color">
										<label>
											<input type="radio" name="color"/>
											<span class="item-color__value" style="background: #fff; border-color: #d9d9d9;"></span>
										</label>
									</div>
								</div>
							</div>
							<?*/?>
						</div>
						<? } ?>

						<div class="card-info">
							<div class="row">
								<div class="col-md-6">
									<div class="card-info__price">Цена от: <strong><n class="js-price-card"><?=$price['PRINT_RATIO_PRICE']?></n>/<?=$actualItem['ITEM_MEASURE']['TITLE']?></strong></div>
									<?
										if($actualItem['ITEM_MEASURE']['ID'] == 6 && ((float)$actualItem['PROPERTIES']['SHIRINA_MM']['VALUE'] > 0 || (float)$actualItem['PROPERTIES']['POLNAYA_SHIRINA_MM']['VALUE'] > 0 || (float)$actualItem['PROPERTIES']['SHIRINA_PANELI_MM']['VALUE'] > 0 || (float)$actualItem['PROPERTIES']['RABOCHAYA_SHIRINA_MM']['VALUE'] > 0)){
									?>
									<p>Цена за кв м зависит от общего объема покупки: калькулятор дает возможность получить специальные условия для приобретения товара до 150 и от 150 кв м. Расчет не учитывает нахлеста и индивидуальных параметров кровли и дает ориентировочный порядок цен. </p>
									<? } ?>
								</div>
								<div class="col-md-6">
									<div class="card-info__guarantee"><strong>2</strong> года Гарантия</div>
									<? if(!empty($arResult['PROPERTIES']['DOC']['VALUE'])){ ?>
									<? $doc = CFile::GetFileArray($arResult['PROPERTIES']['DOC']['VALUE']); ?>
									<div class="card-info__docs"><a href="<?=$doc['SRC']?>" class="card-info__docs btn-custom" download="<?=$doc['ORIGINAL_NAME']?>"><?=(empty($doc['DESCRIPTION']) ? 'Цветовые палитры' : $doc['DESCRIPTION'] )?></a></div>
									<? } ?>
								</div>
							</div>
						</div>
				<?
					if($actualItem['ITEM_MEASURE']['ID'] == 6 && ((float)$actualItem['PROPERTIES']['SHIRINA_MM']['VALUE'] > 0 || (float)$actualItem['PROPERTIES']['POLNAYA_SHIRINA_MM']['VALUE'] > 0 || (float)$actualItem['PROPERTIES']['SHIRINA_PANELI_MM']['VALUE'] > 0 || (float)$actualItem['PROPERTIES']['RABOCHAYA_SHIRINA_MM']['VALUE'] > 0)){
						if((float)$actualItem['PROPERTIES']['SHIRINA_MM']['VALUE'] > 0){
							$SHIRINA = (float)$actualItem['PROPERTIES']['SHIRINA_MM']['VALUE'];
						}
						elseif((float)$actualItem['PROPERTIES']['POLNAYA_SHIRINA_MM']['VALUE'] > 0){
							$SHIRINA = (float)$actualItem['PROPERTIES']['POLNAYA_SHIRINA_MM']['VALUE'];
						}
						elseif((float)$actualItem['PROPERTIES']['SHIRINA_PANELI_MM']['VALUE'] > 0){
							$SHIRINA = (float)$actualItem['PROPERTIES']['SHIRINA_PANELI_MM']['VALUE'];
						}
						elseif((float)$actualItem['PROPERTIES']['RABOCHAYA_SHIRINA_MM']['VALUE'] > 0){
							$SHIRINA = (float)$actualItem['PROPERTIES']['RABOCHAYA_SHIRINA_MM']['VALUE'];
						}
						else{
							$SHIRINA = 1000;
						}
						$SHIRINA = number_format($SHIRINA / 1000, 2, '.', '');
				?>
				<div class="calculator-card">
					<div class="line-calculator js-line-calculator">
						<div class="line-calculator__title">Выберите длину листа <br>и количество листов:</div>
						<div class="line-calculator__item">
							<div class="line-calculator__subtitle">Длина, м:</div>
							<input class="js-calc-dlinna" type="text" value="0">
						</div>
						<div class="line-calculator__item">
							<div class="line-calculator__subtitle">Ширина, м:</div>
							<div class="line-calculator__value"><?=$SHIRINA?></div>
						</div>
						<div class="line-calculator__item">
							<div class="line-calculator__subtitle">Листов, шт:</div>
							<input class="js-calc-count" type="text" value="0">
						</div>
						<div class="line-calculator__total js-calc-total" shirina="<?=$SHIRINA?>" price="<?=$price['RATIO_PRICE']?>">= <n class="js-line-ploshad">0</n> м<sup>2</sup> х <n class="js-price-card"><?=$price['PRINT_RATIO_PRICE']?></n> = от <n class="js-line-total">0</n> ₽</div>
					</div>
					<div class="line-calculator"><a href="#" class="js-add-line-calculator">Добавить размер</a></div>
					<div class="total-calculator">
						<div class="total-calculator__item">
							<div class="total-calculator__title">Общий метраж заказа:</div>
							<div class="total-calculator__value"><n class="js-total-ploshad">0</n> м2</div>
						</div>
						<div class="total-calculator__item">
							<div class="total-calculator__title">Общая сумма заказа:</div>
							<div class="total-calculator__value"><strong>от <n class="js-total-price">0</n> ₽</strong></div>
						</div>
						<?if($actualItem['CAN_BUY']){?>
						<a href="#" class="btn-main js-buy-product">Заказать</a>
						<? } ?>
					</div>
				</div>
				<? }else{ ?>
				<div class="calculator-card not-calculator-card">
					<div class="total-calculator">
						<?if($actualItem['CAN_BUY']){?>
						<div class="quantity">
							<div class="js-quantity-down quantity-button quantity-down">-</div>
							<input class="js-quantity-input" type="number" min="1" step="1" value="1">
							<div class="js-quantity-up quantity-button quantity-up">+</div>
						</div>
						<a href="#" class="btn-main js-buy-product">Заказать</a>
						<? } ?>
					</div>
				</div>
				<? } ?>
			</div>
		</div>
		<div class="row">
			<div class="col-lg-6">
				<div class="show-mob">
					<ul class="tabs">
						<li class="active"><a href="#tab_card_mob1">Описание</a></li>
						<li><a href="#tab_card_mob2">Доставка</a></li>
					</ul>
					<div class="tab-container">
						<div class="tab-pane" id="tab_card_mob1">
							<?=$detailTextForMobile?>
						</div>
						<div class="tab-pane" id="tab_card_mob2">
							<?$APPLICATION->IncludeComponent("bitrix:main.include", "", ["AREA_FILE_SHOW" => "file", "PATH" => SITE_DIR."include/card-tab-delivery.php"], false, ['HIDE_ICONS' => 'N']);?>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</section>

<?php
if($haveOffers){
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
					$current = '<dt>'.$property['NAME'].'</dt><dd>'.(
						is_array($property['VALUE'])
							? implode(' / ', $property['VALUE'])
							: $property['VALUE']
						).'</dd>';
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
			'USE_CATALOG' => false,
			'SHOW_QUANTITY' => false,
			'SHOW_PRICE' => false,
			'SHOW_DISCOUNT_PERCENT' => false,
			'SHOW_OLD_PRICE' => false,
			'USE_PRICE_COUNT' => false,
			'DISPLAY_COMPARE' => false,
			'SHOW_SKU_PROPS' => $arResult['SHOW_OFFERS_PROPS'],
			'OFFER_GROUP' => $arResult['OFFER_GROUP'],
			'MAIN_PICTURE_MODE' => false,
			'ADD_TO_BASKET_ACTION' => false,
			'SHOW_CLOSE_POPUP' => false,
			'SHOW_MAX_QUANTITY' => false,
			'RELATIVE_QUANTITY_FACTOR' => false,
			'TEMPLATE_THEME' => $arParams['TEMPLATE_THEME'],
			'USE_STICKERS' => false,
			'USE_SUBSCRIBE' => false,
			'SHOW_SLIDER' => false,
			'SLIDER_INTERVAL' => false,
			'ALT' => $alt,
			'TITLE' => $title,
			'MAGNIFIER_ZOOM_PERCENT' => 200,
			'USE_ENHANCED_ECOMMERCE' => $arParams['USE_ENHANCED_ECOMMERCE'],
			'DATA_LAYER_NAME' => $arParams['DATA_LAYER_NAME'],
			'BRAND_PROPERTY' => !empty($arResult['DISPLAY_PROPERTIES'][$arParams['BRAND_PROPERTY']])
				? $arResult['DISPLAY_PROPERTIES'][$arParams['BRAND_PROPERTY']]['DISPLAY_VALUE']
				: null,
			'SHOW_SKU_DESCRIPTION' => $arParams['SHOW_SKU_DESCRIPTION'],
			'DISPLAY_PREVIEW_TEXT_MODE' => $arParams['DISPLAY_PREVIEW_TEXT_MODE']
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
			'CATEGORY' => $arResult['CATEGORY_PATH'],
			'DETAIL_TEXT' => $arResult['DETAIL_TEXT'],
			'DETAIL_TEXT_TYPE' => $arResult['DETAIL_TEXT_TYPE'],
			'PREVIEW_TEXT' => $arResult['PREVIEW_TEXT'],
			'PREVIEW_TEXT_TYPE' => $arResult['PREVIEW_TEXT_TYPE']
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
?>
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
}
unset($actualItem, $itemIds, $jsParams);
?>

<?php
$jsonLdItem = !empty($arResult['OFFERS'])
	? ($arResult['OFFERS'][$arResult['OFFERS_SELECTED']] ?? reset($arResult['OFFERS']))
	: $arResult;
$jsonLdPrice = $jsonLdItem['ITEM_PRICES'][$jsonLdItem['ITEM_PRICE_SELECTED']] ?? null;

if (!empty($jsonLdPrice)) {
	$jsonLdName = !empty($arResult['IPROPERTY_VALUES']['ELEMENT_PAGE_TITLE'])
		? $arResult['IPROPERTY_VALUES']['ELEMENT_PAGE_TITLE']
		: $arResult['NAME'];
	$jsonLdImage = $schemaImageSrc;
	$jsonLdUrl = $schemaProductUrl;
	$jsonLdDescription = trim(strip_tags((string)($arResult['DETAIL_TEXT'] ?: $arResult['PREVIEW_TEXT'])));
	$productSchema = [
		'@context' => 'https://schema.org',
		'@type' => 'Product',
		'name' => $jsonLdName,
		'sku' => (string)$arResult['ID'],
		'url' => $jsonLdUrl,
		'offers' => [
			'@type' => 'Offer',
			'url' => $jsonLdUrl,
			'priceCurrency' => $jsonLdPrice['CURRENCY'],
			'price' => (float)$jsonLdPrice['RATIO_PRICE'],
			'availability' => 'https://schema.org/' . ($jsonLdItem['CAN_BUY'] ? 'InStock' : 'OutOfStock'),
			'priceValidUntil' => date('Y-m-d', strtotime('+1 month')),
		],
	];
	if ($jsonLdDescription !== '') {
		$productSchema['description'] = $jsonLdDescription;
	}
	if ($jsonLdImage !== '') {
		$productSchema['image'] = [$jsonLdImage];
	}
	echo '<script type="application/ld+json">' .
		json_encode($productSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) .
		'</script>';
}
?>

<section class="recommendations">
	<div class="container">
		<h2 class="title-section">Похожие товары</h2>
		<?
			include $_SERVER["DOCUMENT_ROOT"]."/catalog/_catalog_param.php";
			global $arrFilter;
			$arrFilter = array(
				'!ID' => (int)$arResult['ID'],
			);
			$_catalog_param = array_merge($_catalog_param, array(
				"FILTER_NAME" => "arrFilter",
				"SET_TITLE" => "N",
				"PAGE_ELEMENT_COUNT" => 10,
				"SECTION_ID" => (int)$arResult['IBLOCK_SECTION_ID'],
				"INCLUDE_SUBSECTIONS" => "Y",
				"ELEMENT_SORT_FIELD" => "sort",
				"ELEMENT_SORT_ORDER" => "asc",
				"ELEMENT_SORT_FIELD2" => "id",
				"ELEMENT_SORT_ORDER2" => "desc",
			));
			$APPLICATION->IncludeComponent(
				"bitrix:catalog.section",
				"catalog_sliders",
				$_catalog_param,
				$component,
				array('HIDE_ICONS' => 'Y')
			);
		?>
	</div>
</section>