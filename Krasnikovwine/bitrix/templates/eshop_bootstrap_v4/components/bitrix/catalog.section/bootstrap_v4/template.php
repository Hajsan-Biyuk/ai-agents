<? if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use \Bitrix\Main\Localization\Loc;

/**
 * @global CMain $APPLICATION
 * @var array $arParams
 * @var array $arResult
 * @var CatalogSectionComponent $component
 * @var CBitrixComponentTemplate $this
 * @var string $templateName
 * @var string $componentPath
 *
 *  _________________________________________________________________________
 * |	Attention!
 * |	The following comments are for system use
 * |	and are required for the component to work correctly in ajax mode:
 * |	<!-- items-container -->
 * |	<!-- pagination-container -->
 * |	<!-- component-end -->
 */

$this->setFrameMode(true);

$FV_SEARCH_MODULE = false;
if(isset($arParams['FV_SEARCH_MODULE']) && $arParams['FV_SEARCH_MODULE'] == 'Y'){
	$FV_SEARCH_MODULE = true;
}

if (!empty($arResult['NAV_RESULT']))
{
	$navParams =  array(
		'NavPageCount' => $arResult['NAV_RESULT']->NavPageCount,
		'NavPageNomer' => $arResult['NAV_RESULT']->NavPageNomer,
		'NavNum' => $arResult['NAV_RESULT']->NavNum
	);
}
else
{
	$navParams = array(
		'NavPageCount' => 1,
		'NavPageNomer' => 1,
		'NavNum' => $this->randString()
	);
}

$showTopPager = false;
$showBottomPager = false;
$showLazyLoad = false;

if ($arParams['PAGE_ELEMENT_COUNT'] > 0 && $navParams['NavPageCount'] > 1)
{
	$showTopPager = $arParams['DISPLAY_TOP_PAGER'];
	$showBottomPager = $arParams['DISPLAY_BOTTOM_PAGER'];
	$showLazyLoad = $arParams['LAZY_LOAD'] === 'Y' && $navParams['NavPageNomer'] != $navParams['NavPageCount'];
}

$templateLibrary = array('popup', 'ajax', 'fx');
$currencyList = '';

if (!empty($arResult['CURRENCIES']))
{
	$templateLibrary[] = 'currency';
	$currencyList = CUtil::PhpToJSObject($arResult['CURRENCIES'], false, true, true);
}

$templateData = array(
	'TEMPLATE_LIBRARY' => $templateLibrary,
	'CURRENCIES' => $currencyList
);
unset($currencyList, $templateLibrary);

$elementEdit = CIBlock::GetArrayByID($arParams['IBLOCK_ID'], 'ELEMENT_EDIT');
$elementDelete = CIBlock::GetArrayByID($arParams['IBLOCK_ID'], 'ELEMENT_DELETE');
$elementDeleteParams = array('CONFIRM' => GetMessage('CT_BCS_TPL_ELEMENT_DELETE_CONFIRM'));

$positionClassMap = array(
	'left' => 'product-item-label-left',
	'center' => 'product-item-label-center',
	'right' => 'product-item-label-right',
	'bottom' => 'product-item-label-bottom',
	'middle' => 'product-item-label-middle',
	'top' => 'product-item-label-top'
);

$discountPositionClass = '';
if ($arParams['SHOW_DISCOUNT_PERCENT'] === 'Y' && !empty($arParams['DISCOUNT_PERCENT_POSITION']))
{
	foreach (explode('-', $arParams['DISCOUNT_PERCENT_POSITION']) as $pos)
	{
		$discountPositionClass .= isset($positionClassMap[$pos]) ? ' '.$positionClassMap[$pos] : '';
	}
}

$labelPositionClass = '';
if (!empty($arParams['LABEL_PROP_POSITION']))
{
	foreach (explode('-', $arParams['LABEL_PROP_POSITION']) as $pos)
	{
		$labelPositionClass .= isset($positionClassMap[$pos]) ? ' '.$positionClassMap[$pos] : '';
	}
}

$arParams['~MESS_BTN_BUY'] = $arParams['~MESS_BTN_BUY'] ?: Loc::getMessage('CT_BCS_TPL_MESS_BTN_BUY');
$arParams['~MESS_BTN_DETAIL'] = $arParams['~MESS_BTN_DETAIL'] ?: Loc::getMessage('CT_BCS_TPL_MESS_BTN_DETAIL');
$arParams['~MESS_BTN_COMPARE'] = $arParams['~MESS_BTN_COMPARE'] ?: Loc::getMessage('CT_BCS_TPL_MESS_BTN_COMPARE');
$arParams['~MESS_BTN_SUBSCRIBE'] = $arParams['~MESS_BTN_SUBSCRIBE'] ?: Loc::getMessage('CT_BCS_TPL_MESS_BTN_SUBSCRIBE');
$arParams['~MESS_BTN_ADD_TO_BASKET'] = $arParams['~MESS_BTN_ADD_TO_BASKET'] ?: Loc::getMessage('CT_BCS_TPL_MESS_BTN_ADD_TO_BASKET');
$arParams['~MESS_NOT_AVAILABLE'] = $arParams['~MESS_NOT_AVAILABLE'] ?: Loc::getMessage('CT_BCS_TPL_MESS_PRODUCT_NOT_AVAILABLE');
$arParams['~MESS_SHOW_MAX_QUANTITY'] = $arParams['~MESS_SHOW_MAX_QUANTITY'] ?: Loc::getMessage('CT_BCS_CATALOG_SHOW_MAX_QUANTITY');
$arParams['~MESS_RELATIVE_QUANTITY_MANY'] = $arParams['~MESS_RELATIVE_QUANTITY_MANY'] ?: Loc::getMessage('CT_BCS_CATALOG_RELATIVE_QUANTITY_MANY');
$arParams['~MESS_RELATIVE_QUANTITY_FEW'] = $arParams['~MESS_RELATIVE_QUANTITY_FEW'] ?: Loc::getMessage('CT_BCS_CATALOG_RELATIVE_QUANTITY_FEW');

$arParams['MESS_BTN_LAZY_LOAD'] = $arParams['MESS_BTN_LAZY_LOAD'] ?: Loc::getMessage('CT_BCS_CATALOG_MESS_BTN_LAZY_LOAD');

$generalParams = array(
	'SHOW_DISCOUNT_PERCENT' => $arParams['SHOW_DISCOUNT_PERCENT'],
	'PRODUCT_DISPLAY_MODE' => $arParams['PRODUCT_DISPLAY_MODE'],
	'SHOW_MAX_QUANTITY' => $arParams['SHOW_MAX_QUANTITY'],
	'RELATIVE_QUANTITY_FACTOR' => $arParams['RELATIVE_QUANTITY_FACTOR'],
	'MESS_SHOW_MAX_QUANTITY' => $arParams['~MESS_SHOW_MAX_QUANTITY'],
	'MESS_RELATIVE_QUANTITY_MANY' => $arParams['~MESS_RELATIVE_QUANTITY_MANY'],
	'MESS_RELATIVE_QUANTITY_FEW' => $arParams['~MESS_RELATIVE_QUANTITY_FEW'],
	'SHOW_OLD_PRICE' => $arParams['SHOW_OLD_PRICE'],
	'USE_PRODUCT_QUANTITY' => $arParams['USE_PRODUCT_QUANTITY'],
	'PRODUCT_QUANTITY_VARIABLE' => $arParams['PRODUCT_QUANTITY_VARIABLE'],
	'ADD_TO_BASKET_ACTION' => $arParams['ADD_TO_BASKET_ACTION'],
	'ADD_PROPERTIES_TO_BASKET' => $arParams['ADD_PROPERTIES_TO_BASKET'],
	'PRODUCT_PROPS_VARIABLE' => $arParams['PRODUCT_PROPS_VARIABLE'],
	'SHOW_CLOSE_POPUP' => $arParams['SHOW_CLOSE_POPUP'],
	'DISPLAY_COMPARE' => $arParams['DISPLAY_COMPARE'],
	'COMPARE_PATH' => $arParams['COMPARE_PATH'],
	'COMPARE_NAME' => $arParams['COMPARE_NAME'],
	'PRODUCT_SUBSCRIPTION' => $arParams['PRODUCT_SUBSCRIPTION'],
	'PRODUCT_BLOCKS_ORDER' => $arParams['PRODUCT_BLOCKS_ORDER'],
	'LABEL_POSITION_CLASS' => $labelPositionClass,
	'DISCOUNT_POSITION_CLASS' => $discountPositionClass,
	'SLIDER_INTERVAL' => $arParams['SLIDER_INTERVAL'],
	'SLIDER_PROGRESS' => $arParams['SLIDER_PROGRESS'],
	'~BASKET_URL' => $arParams['~BASKET_URL'],
	'~ADD_URL_TEMPLATE' => $arResult['~ADD_URL_TEMPLATE'],
	'~BUY_URL_TEMPLATE' => $arResult['~BUY_URL_TEMPLATE'],
	'~COMPARE_URL_TEMPLATE' => $arResult['~COMPARE_URL_TEMPLATE'],
	'~COMPARE_DELETE_URL_TEMPLATE' => $arResult['~COMPARE_DELETE_URL_TEMPLATE'],
	'TEMPLATE_THEME' => $arParams['TEMPLATE_THEME'],
	'USE_ENHANCED_ECOMMERCE' => $arParams['USE_ENHANCED_ECOMMERCE'],
	'DATA_LAYER_NAME' => $arParams['DATA_LAYER_NAME'],
	'BRAND_PROPERTY' => $arParams['BRAND_PROPERTY'],
	'MESS_BTN_BUY' => $arParams['~MESS_BTN_BUY'],
	'MESS_BTN_DETAIL' => $arParams['~MESS_BTN_DETAIL'],
	'MESS_BTN_COMPARE' => $arParams['~MESS_BTN_COMPARE'],
	'MESS_BTN_SUBSCRIBE' => $arParams['~MESS_BTN_SUBSCRIBE'],
	'MESS_BTN_ADD_TO_BASKET' => $arParams['~MESS_BTN_ADD_TO_BASKET'],
	'MESS_NOT_AVAILABLE' => $arParams['~MESS_NOT_AVAILABLE']
);

$obName = 'ob'.preg_replace('/[^a-zA-Z0-9_]/', 'x', $this->GetEditAreaId($navParams['NavNum']));
$containerName = 'container-'.$navParams['NavNum'];

$themeClass = isset($arParams['TEMPLATE_THEME']) ? ' bx-'.$arParams['TEMPLATE_THEME'] : '';

if($FV_SEARCH_MODULE && !empty($arResult['ITEMS'])){
	if($arParams["IBLOCK_ID"] == 4){
		$arResult['NAME'] = 'Результат поиска алкоголь: ' . htmlspecialcharsbx(is_string($_REQUEST['q'] ?? null) ? $_REQUEST['q'] : '');
	}
	elseif($arParams["IBLOCK_ID"] == 8){
		$arResult['NAME'] = 'Результат поиска бакалея: ' . htmlspecialcharsbx(is_string($_REQUEST['q'] ?? null) ? $_REQUEST['q'] : '');
	}
}


$kwChpu = false;
if (\Bitrix\Main\Loader::includeModule("iblock")) {
	$kwUrl = $APPLICATION->GetCurPage(false);
	$kwUrls = array_values(array_unique(array(
		$kwUrl,
		rtrim($kwUrl, "/"),
		rtrim($kwUrl, "/")."/",
	)));
	$kwRes = CIBlockElement::GetList(
		array(),
		array(
			"IBLOCK_ID" => 9,
			"ACTIVE" => "Y",
			"PROPERTY_NEW_URL" => $kwUrls,
		),
		false,
		array("nTopCount" => 1),
		array("ID", "NAME", "DETAIL_TEXT", "DETAIL_TEXT_TYPE", "PROPERTY_SEO_H1", "PROPERTY_NEW_URL")
	);
	if ($kwEl = $kwRes->GetNext()) {
		$kwChpu = $kwEl;
		$kwH1 = "";
		$kwH1Val = $kwEl["PROPERTY_SEO_H1_VALUE"];
		if (is_array($kwH1Val) && !empty($kwH1Val["TEXT"])) {
			$kwH1 = trim(strip_tags($kwH1Val["TEXT"]));
		} elseif (!is_array($kwH1Val)) {
			$kwH1 = trim(strip_tags((string)$kwH1Val));
		}
		if ($kwH1 === "" && !empty($kwEl["NAME"])) {
			$kwH1 = $kwEl["NAME"];
		}
		if ($kwH1 !== "") {
			$arResult["NAME"] = $kwH1;
		}
		if (!empty($kwEl["~DETAIL_TEXT"])) {
			$arResult["DESCRIPTION"] = $kwEl["~DETAIL_TEXT"];
		} else {
			$arResult["DESCRIPTION"] = "";
		}
	}
}

$catalog_view = 'card-view';

?>
<?
// if($arResult['NAME'] == ''){
	// $arResult['NAME'] = '';//
// }
?>
<h1 class="title-section"><?=$arResult['NAME']?></h1>
<?php if(!$FV_SEARCH_MODULE && empty($kwChpu)){ ?>
<?php
	$sectionListParams = array(
		"IBLOCK_TYPE" => $arParams["IBLOCK_TYPE"],
		"IBLOCK_ID" => $arParams["IBLOCK_ID"],
		"SECTION_ID" => $arParams["SECTION_ID"],
		"SECTION_CODE" => $arParams["SECTION_CODE"],
		"COUNT_ELEMENTS" => 'N',
		"TOP_DEPTH" => 1,//$arParams["SECTION_TOP_DEPTH"],
		"SECTION_URL" => $arParams["SECTION_URL"],
		"VIEW_MODE" => $arParams["SECTIONS_VIEW_MODE"],
		"SHOW_PARENT_NAME" => 'N',
		"HIDE_SECTION_NAME" => (isset($arParams["SECTIONS_HIDE_SECTION_NAME"]) ? $arParams["SECTIONS_HIDE_SECTION_NAME"] : "N"),
		"ADD_SECTIONS_CHAIN" => (isset($arParams["ADD_SECTIONS_CHAIN"]) ? $arParams["ADD_SECTIONS_CHAIN"] : '')
	);
	if($arParams["SECTION_ID"] == 33 || $arParams["SECTION_ID"] == 36){
		$APPLICATION->IncludeComponent(
			"bitrix:catalog.section.list",
			"fv_tags",
			$sectionListParams,
			$component,
			array("HIDE_ICONS" => "Y")
		);
	}
	else{
		$kwSectionChildren = array();
		$dbRes = CIBlockSection::GetList(array("sort" => "ASC"), array('IBLOCK_ID' => $arParams["IBLOCK_ID"], 'GLOBAL_ACTIVE' => 'Y', 'SECTION_ID' => $arParams["SECTION_ID"]), false, array("ID", "NAME", "CODE", "SECTION_PAGE_URL", "PICTURE"));
		while($section_child = $dbRes->GetNext()){
			$kwSectionChildren[] = $section_child;
		}
		if(!empty($kwSectionChildren)){
			echo '<div class="tags-wrap">';
			foreach($kwSectionChildren as $section_child){
	?>
			<a href="<?=$section_child['SECTION_PAGE_URL']?>" class="item-tag"><?=$section_child['NAME']?></a>
	<?php
			}
			echo '</div>';
		}
	}

	unset($sectionListParams);
	
	$catalog_view = 'card-view';
	if(isset($arParams["AAC_VIEW"]))
		$catalog_view = $arParams["AAC_VIEW"];
	/*if(isset($_COOKIE["catalog-view"])){
		$catalog_view = $_COOKIE["catalog-view"];
	}*/
	
	$catalog_sort = '';
	if(isset($_COOKIE["catalog-sort"])){
		$catalog_sort = $_COOKIE["catalog-sort"];
	}
	$catalog_order = 'ASC';
	if(isset($_COOKIE["catalog-order"])){
		$catalog_order = $_COOKIE["catalog-order"];
	}
	
?> 
<div class="top-filter">
	<div class="top-filter__left js-sort">
		<a href="#" sort="shows" class="filter-category <?=($catalog_sort == 'shows' ? 'active ' . $catalog_order : '')?>">По популярности <i class="far fa-chevron-down"></i></a>
		<a href="#" sort="name" class="filter-category <?=($catalog_sort == 'name' ? 'active ' . $catalog_order : '')?>">По алфавиту <i class="far fa-chevron-down"></i></a>
		<a href="#" sort="<?=($arParams["IBLOCK_ID"] == 4 ? 'catalog_PRICE_2' : 'catalog_PRICE_3')?>" class="filter-category <?=(($catalog_sort == 'catalog_PRICE_2' || $catalog_sort == 'catalog_PRICE_3') ? 'active ' . $catalog_order : '')?>">По цене <i class="far fa-chevron-down"></i></a>
	</div>
	<div class="top-filter__right js-view">
		<a href="#" class="btn-filter <?=($catalog_view == 'card-view' ? 'active' : '')?>" rel="card-view"><i class="fas fa-th-large"></i></a>
		<a href="#" class="btn-filter <?=($catalog_view == 'list-view' ? 'active' : '')?>" rel="list-view"><i class="fas fa-list"></i></a>
	</div>
</div>
<?php } ?>

<div class="row row_catalog <?=$catalog_view?>">
	<?
	
	$BasketItems = array(); // «в корзине» отмечает footer.php: шаблон кешируется для всех
	
	if (!empty($arResult['ITEMS']) && !empty($arResult['ITEM_ROWS'])){
		$areaIds = array();

		foreach ($arResult['ITEMS'] as $item)
		{
			$uniqueId = $item['ID'].'_'.md5($this->randString().$component->getAction());
			$areaIds[$item['ID']] = $this->GetEditAreaId($uniqueId);
			$this->AddEditAction($uniqueId, $item['EDIT_LINK'], $elementEdit);
			$this->AddDeleteAction($uniqueId, $item['DELETE_LINK'], $elementDelete, $elementDeleteParams);
		}

		foreach ($arResult['ITEM_ROWS'] as $rowData)
		{
			$rowItems = array_splice($arResult['ITEMS'], 0, $rowData['COUNT']);
			foreach ($rowItems as $item)
			{
				?>
				<div class="<?=($FV_SEARCH_MODULE ? 'col-md-3' : 'col-md-4')?> col-6">
					<?
					$APPLICATION->IncludeComponent(
						'bitrix:catalog.item',
						'bootstrap_v4',
						array(
							'RESULT' => array(
								'ITEM' => $item,
								'AREA_ID' => $areaIds[$item['ID']],
								'TYPE' => $rowData['TYPE'],
								'BIG_LABEL' => 'N',
								'BIG_DISCOUNT_PERCENT' => 'N',
								'BIG_BUTTONS' => 'Y',
								'SCALABLE' => 'N',
								'BASKETITEMS' => $BasketItems,
							),
							'PARAMS' => $generalParams
								+ array('SKU_PROPS' => $arResult['SKU_PROPS'][$item['IBLOCK_ID']])
						),
						$component,
						array('HIDE_ICONS' => 'N')
					);
					?>
				</div>
				<?
			}
		}
		unset($generalParams, $rowItems);

	}
	?>
	<div class="row fv-page-container">
		<?=$arResult['NAV_STRING']?>
	</div>

	<?
	$signer = new \Bitrix\Main\Security\Sign\Signer;
	$signedTemplate = $signer->sign($templateName, 'catalog.section');
	$signedParams = $signer->sign(base64_encode(serialize($arResult['ORIGINAL_PARAMETERS'])), 'catalog.section');
	?>
	<script>
		BX.message({
			BTN_MESSAGE_BASKET_REDIRECT: '<?=GetMessageJS('CT_BCS_CATALOG_BTN_MESSAGE_BASKET_REDIRECT')?>',
			BASKET_URL: '<?=$arParams['BASKET_URL']?>',
			ADD_TO_BASKET_OK: '<?=GetMessageJS('ADD_TO_BASKET_OK')?>',
			TITLE_ERROR: '<?=GetMessageJS('CT_BCS_CATALOG_TITLE_ERROR')?>',
			TITLE_BASKET_PROPS: '<?=GetMessageJS('CT_BCS_CATALOG_TITLE_BASKET_PROPS')?>',
			TITLE_SUCCESSFUL: '<?=GetMessageJS('ADD_TO_BASKET_OK')?>',
			BASKET_UNKNOWN_ERROR: '<?=GetMessageJS('CT_BCS_CATALOG_BASKET_UNKNOWN_ERROR')?>',
			BTN_MESSAGE_SEND_PROPS: '<?=GetMessageJS('CT_BCS_CATALOG_BTN_MESSAGE_SEND_PROPS')?>',
			BTN_MESSAGE_CLOSE: '<?=GetMessageJS('CT_BCS_CATALOG_BTN_MESSAGE_CLOSE')?>',
			BTN_MESSAGE_CLOSE_POPUP: '<?=GetMessageJS('CT_BCS_CATALOG_BTN_MESSAGE_CLOSE_POPUP')?>',
			COMPARE_MESSAGE_OK: '<?=GetMessageJS('CT_BCS_CATALOG_MESS_COMPARE_OK')?>',
			COMPARE_UNKNOWN_ERROR: '<?=GetMessageJS('CT_BCS_CATALOG_MESS_COMPARE_UNKNOWN_ERROR')?>',
			COMPARE_TITLE: '<?=GetMessageJS('CT_BCS_CATALOG_MESS_COMPARE_TITLE')?>',
			PRICE_TOTAL_PREFIX: '<?=GetMessageJS('CT_BCS_CATALOG_PRICE_TOTAL_PREFIX')?>',
			RELATIVE_QUANTITY_MANY: '<?=CUtil::JSEscape($arParams['MESS_RELATIVE_QUANTITY_MANY'])?>',
			RELATIVE_QUANTITY_FEW: '<?=CUtil::JSEscape($arParams['MESS_RELATIVE_QUANTITY_FEW'])?>',
			BTN_MESSAGE_COMPARE_REDIRECT: '<?=GetMessageJS('CT_BCS_CATALOG_BTN_MESSAGE_COMPARE_REDIRECT')?>',
			BTN_MESSAGE_LAZY_LOAD: '<?=CUtil::JSEscape($arParams['MESS_BTN_LAZY_LOAD'])?>',
			BTN_MESSAGE_LAZY_LOAD_WAITER: '<?=GetMessageJS('CT_BCS_CATALOG_BTN_MESSAGE_LAZY_LOAD_WAITER')?>',
			SITE_ID: '<?=CUtil::JSEscape($component->getSiteId())?>'
		});
		var <?=$obName?> = new JCCatalogSectionComponent({
			siteId: '<?=CUtil::JSEscape($component->getSiteId())?>',
			componentPath: '<?=CUtil::JSEscape($componentPath)?>',
			navParams: <?=CUtil::PhpToJSObject($navParams)?>,
			deferredLoad: false, // enable it for deferred load
			initiallyShowHeader: '<?=!empty($arResult['ITEM_ROWS'])?>',
			bigData: <?=CUtil::PhpToJSObject($arResult['BIG_DATA'])?>,
			lazyLoad: !!'<?=$showLazyLoad?>',
			loadOnScroll: !!'<?=($arParams['LOAD_ON_SCROLL'] === 'Y')?>',
			template: '<?=CUtil::JSEscape($signedTemplate)?>',
			ajaxId: '<?=CUtil::JSEscape($arParams['AJAX_ID'])?>',
			parameters: '<?=CUtil::JSEscape($signedParams)?>',
			container: '<?=$containerName?>'
		});
	</script>
</div>

<?php if(!empty($arResult['DESCRIPTION'])){ ?>
<div class="row_catalog-description">
	<div class="container">
		<?=$arResult['DESCRIPTION']?>
	</div>
</div>
<?php } ?>