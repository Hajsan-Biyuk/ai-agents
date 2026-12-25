<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();?>
<?$this->setFrameMode(true);?>
<?
$APPLICATION->AddHeadString('<meta name="robots" content="index, follow">',true);
use Bitrix\Main\Loader,
	Bitrix\Main\Localization\Loc,
	Bitrix\Main\ModuleManager;

Loader::includeModule("iblock");


global $arTheme, $NextSectionID, $arRegion;
use Bitrix\Highloadblock as HL;
$arPageParams = $arSection = $section = array();
$_SESSION['SMART_FILTER_VAR'] = $arParams['FILTER_NAME'];

$bUseModuleProps = \Bitrix\Main\Config\Option::get("iblock", "property_features_enabled", "N") === "Y";

$APPLICATION->SetPageProperty("HIDE_LEFT_BLOCK", (($arTheme["LEFT_BLOCK_CATALOG_SECTIONS"]["VALUE"] == "Y" && !($arTheme['HEADER_TYPE']['VALUE'] == 28 || $arTheme['HEADER_TYPE']['VALUE'] == 29)  ? "N" : "Y")));
?>

<?$APPLICATION->AddViewContent('right_block_class', 'catalog_page ');?>
<?if(CMax::checkAjaxRequest2()):?>
	<div>
<?endif;?>
		<?php if(false) { ?>
<?$APPLICATION->ShowViewContent('dop_banner');?>
<?$APPLICATION->IncludeFile('/include/brands_filter.php', [], ['SHOW_BORDER'=>true, 'MODE'=>'php']);?>
		<?php } ?>
<div class="top-content-block">
	<?$APPLICATION->ShowViewContent('top_content');?>
	<?$APPLICATION->ShowViewContent('top_content2');?>
</div>
<?if(CMax::checkAjaxRequest2()):?>
	</div>
<?endif;?>


<?

// get current section ID
if($arResult["VARIABLES"]["SECTION_ID"] > 0){
	$arSectionFilter = array('GLOBAL_ACTIVE' => 'Y', "ID" => $arResult["VARIABLES"]["SECTION_ID"], "IBLOCK_ID" => $arParams["IBLOCK_ID"]);
}
elseif(strlen(trim($arResult["VARIABLES"]["SECTION_CODE"])) > 0){
	$arSectionFilter = array('GLOBAL_ACTIVE' => 'Y', "=CODE" => $arResult["VARIABLES"]["SECTION_CODE"], "IBLOCK_ID" => $arParams["IBLOCK_ID"]);
}
$section = CMaxCache::CIBlockSection_GetList(array('CACHE' => array("MULTI" =>"N", "TAG" => CMaxCache::GetIBlockCacheTag($arParams["IBLOCK_ID"]))), CMax::makeSectionFilterInRegion($arSectionFilter), false, array("ID", "IBLOCK_ID", "NAME", "DESCRIPTION", "PICTURE", "DETAIL_PICTURE", "UF_SECTION_DESCR", "UF_OFFERS_TYPE", 'UF_FILTER_VIEW', 'UF_LINE_ELEMENT_CNT', 'UF_TABLE_PROPS', 'UF_SECTION_BG_DARK', 'UF_LINKED_BLOG', 'UF_BLOG_BOTTOM', 'UF_BLOG_WIDE', 'UF_BLOG_MOBILE', 'UF_LINKED_BANNERS', 'UF_BANNERS_BOTTOM', 'UF_BANNERS_WIDE', 'UF_BANNERS_MOBILE', 'UF_DOP_BANNER', 'UF_TEXT_TOP', 'UF_DOP_TEXT_BANNER', $arParams["SECTION_DISPLAY_PROPERTY"], $arParams["SECTION_BG"], "IBLOCK_SECTION_ID", "DEPTH_LEVEL", "LEFT_MARGIN", "RIGHT_MARGIN"));
CMax::AddMeta([
	'og:image' => ($section['PICTURE'] || $section['DETAIL_PICTURE'] ? CFile::GetPath($section['PICTURE'] ?: $section['DETAIL_PICTURE']) : false),
]);

$typeSKU = '';
$bSetElementsLineRow = false;

if ($section) {
	$arSection["ID"] = $section["ID"];
	$arSection["NAME"] = $section["NAME"];
	$arSection["IBLOCK_SECTION_ID"] = $section["IBLOCK_SECTION_ID"];
	$arSection["DEPTH_LEVEL"] = $section["DEPTH_LEVEL"];
	if ($section[$arParams["SECTION_DISPLAY_PROPERTY"]]) {
		$arDisplayRes = CUserFieldEnum::GetList(array(), array("ID" => $section[$arParams["SECTION_DISPLAY_PROPERTY"]]));
		if ($arDisplay = $arDisplayRes->GetNext()) {
			$arSection["DISPLAY"] = $arDisplay["XML_ID"];
		}
	}
	if ($section["UF_LINE_ELEMENT_CNT"]) {
		$arCntRes = CUserFieldEnum::GetList(array(), array("ID" => $section["UF_LINE_ELEMENT_CNT"]));
		if ($arLineCnt = $arCntRes->GetNext()) {
			$arParams["LINE_ELEMENT_COUNT"] = $arLineCnt["XML_ID"];
			$bSetElementsLineRow = true;
		}
	}
	$viewTableProps = 0;
    if ($section['UF_TABLE_PROPS']) {
        $viewTableProps = $section['UF_TABLE_PROPS'];
    }

	$posSectionDescr = COption::GetOptionString("aspro.max", "SHOW_SECTION_DESCRIPTION", "BOTTOM", SITE_ID);
	if(strlen($section["DESCRIPTION"])){
		$arSection["DESCRIPTION"] = $section["DESCRIPTION"];
	}
	if(strlen($section["UF_SECTION_DESCR"])){
		$arSection["UF_SECTION_DESCR"] = $section["UF_SECTION_DESCR"];
	}

	global $arSubSectionFilter;
	$arSubSectionFilter = array(
		"SECTION_ID" => $arSection["ID"],
		"IBLOCK_ID" => $arParams['IBLOCK_ID'],
		"ACTIVE" => "Y",
		"GLOBAL_ACTIVE" => "Y",
	);
	$iSectionsCount = CMaxCache::CIBlockSection_GetCount(array('CACHE' => array("TAG" => CMaxCache::GetIBlockCacheTag($arParams["IBLOCK_ID"]))), CMax::makeSectionFilterInRegion($arSubSectionFilter));
	

	
	$catalog_available = $arParams['HIDE_NOT_AVAILABLE'];
	if (!isset($arParams['HIDE_NOT_AVAILABLE'])) {
		$catalog_available = 'N';
	}
	if ($arParams['HIDE_NOT_AVAILABLE'] != 'Y' && $arParams['HIDE_NOT_AVAILABLE'] != 'L') {
		$catalog_available = 'N';
	}
	if ($arParams['HIDE_NOT_AVAILABLE'] == 'Y') {
		$catalog_available = 'Y';
	}
	$arElementFilter = array("SECTION_ID" => $arSection["ID"], "ACTIVE" => "Y", "INCLUDE_SUBSECTIONS" => $arParams["INCLUDE_SUBSECTIONS"], "IBLOCK_ID" => $arParams["IBLOCK_ID"]);
	if ($arParams["INCLUDE_SUBSECTIONS"] == "A") {
		$arElementFilter["INCLUDE_SUBSECTIONS"] = "Y";
		$arElementFilter["SECTION_GLOBAL_ACTIVE"] = "Y";
		$arElementFilter["SECTION_ACTIVE "] = "Y";
	}
	if ($arParams['HIDE_NOT_AVAILABLE'] == 'Y') {
		$arElementFilter["CATALOG_AVAILABLE"] = $catalog_available;
	}

	$itemsCnt = CMaxCache::CIBlockElement_GetList(array("CACHE" => array("TAG" => CMaxCache::GetIBlockCacheTag($arParams["IBLOCK_ID"]))), CMax::makeElementFilterInRegion($arElementFilter), array());

	// set offer type & smartfilter view
	$typeTmpSKU = $viewTmpFilter = 0;
	if ($section['UF_OFFERS_TYPE']) {
		$typeTmpSKU = $section['UF_OFFERS_TYPE'];
	}
	if ($section['UF_FILTER_VIEW']) {
		$viewTmpFilter = $section['UF_FILTER_VIEW'];
	}
	if ($section['UF_LINKED_BLOG']) {
		$linkedArticles = $section['UF_LINKED_BLOG'];
	}
	if ($section['UF_BLOG_BOTTOM']) {
		$linkedArticlesPos = 'bottom';
	}
	if ($section['UF_BLOG_WIDE']) {
		$linkedArticlesRows = $section['UF_BLOG_WIDE'];
	}
	if ($section['UF_BLOG_MOBILE']) {
		$linkedArticlesRowsMobile = $section['UF_BLOG_MOBILE'];
	}
	if ($section['UF_LINKED_BANNERS']) {
		$linkedBanners = $section['UF_LINKED_BANNERS'];
	}
	if ($section['UF_BANNERS_BOTTOM']) {
		$linkedBannersPos = 'bottom';
	}
	if ($section['UF_BANNERS_WIDE']) {
		$linkedBannersRows = $section['UF_BANNERS_WIDE'];
	}
	if ($section['UF_BANNERS_MOBILE']) {
		$linkedBannersRowsMobile = $section['UF_BANNERS_MOBILE'];
	}

	if (!$typeTmpSKU || !$viewTmpFilter || !$arSection["DISPLAY"] || !$bSetElementsLineRow 
		|| !$linkedArticles	|| !$linkedArticlesPos || $linkedArticlesRows || $linkedArticlesRowsMobile
		|| !$linkedBanners	|| !$linkedBannersPos || $linkedBannersRows || $linkedBannersRowsMobile || !$viewTableProps
		) {
		if ($section['DEPTH_LEVEL'] > 1) {
			$sectionParent = CMaxCache::CIBlockSection_GetList(array('CACHE' => array("MULTI" =>"N", "TAG" => CMaxCache::GetIBlockCacheTag($arParams["IBLOCK_ID"]))), array('GLOBAL_ACTIVE' => 'Y', "ID" => $section["IBLOCK_SECTION_ID"], "IBLOCK_ID" => $arParams["IBLOCK_ID"]), false, array("ID", "IBLOCK_ID", "NAME", "UF_OFFERS_TYPE", 'UF_FILTER_VIEW', $arParams["SECTION_DISPLAY_PROPERTY"], "UF_LINE_ELEMENT_CNT", "UF_TABLE_PROPS", "UF_LINKED_BLOG", 'UF_BLOG_BOTTOM', 'UF_BLOG_WIDE', 'UF_BLOG_MOBILE', 'UF_LINKED_BANNERS', 'UF_BANNERS_BOTTOM', 'UF_BANNERS_WIDE', 'UF_BANNERS_MOBILE',));
			if ($sectionParent['UF_OFFERS_TYPE'] && !$typeTmpSKU) {
				$typeTmpSKU = $sectionParent['UF_OFFERS_TYPE'];
			}
			if ($sectionParent['UF_FILTER_VIEW'] && !$viewTmpFilter) {
				$viewTmpFilter = $sectionParent['UF_FILTER_VIEW'];
			}
			if ($sectionParent['UF_LINKED_BLOG'] && !$linkedArticles) {
				$linkedArticles = $sectionParent['UF_LINKED_BLOG'];
			}
			if ($sectionParent['UF_BLOG_BOTTOM'] && !$linkedArticlesPos) {
				$linkedArticlesPos = 'bottom';
			}
			if ($sectionParent['UF_BLOG_WIDE'] && !$linkedArticlesRows) {
				$linkedArticlesRows = $sectionParent['UF_BLOG_WIDE'];
			}
			if ($sectionParent['UF_BLOG_MOBILE'] && !$linkedArticlesRowsMobile) {
				$linkedArticlesRowsMobile = $sectionParent['UF_BLOG_MOBILE'];
			}
			if ($sectionParent['UF_LINKED_BANNERS'] && !$linkedBanners) {
				$linkedBanners = $sectionParent['UF_LINKED_BANNERS'];
			}
			if ($sectionParent['UF_BANNERS_BOTTOM'] && !$linkedBannersPos) {
				$linkedBannersPos = 'bottom';
			}
			if ($sectionParent['UF_BANNERS_WIDE'] && !$linkedBannersRows) {
				$linkedBannersRows = $sectionParent['UF_BANNERS_WIDE'];
			}
			if ($sectionParent['UF_BANNERS_MOBILE'] && !$linkedBannersRowsMobile) {
				$linkedBannersRowsMobile = $sectionParent['UF_BANNERS_MOBILE'];
			}
			if ($sectionParent[$arParams["SECTION_DISPLAY_PROPERTY"]] && !$arSection["DISPLAY"]) {
				$arDisplayRes = CUserFieldEnum::GetList(array(), array("ID" => $sectionParent[$arParams["SECTION_DISPLAY_PROPERTY"]]));
				if ($arDisplay = $arDisplayRes->GetNext()) {
					$arSection["DISPLAY"] = $arDisplay["XML_ID"];
				}
			}
			if ($sectionParent["UF_LINE_ELEMENT_CNT"] && !$bSetElementsLineRow) {
				$arCntRes = CUserFieldEnum::GetList(array(), array("ID" => $sectionParent["UF_LINE_ELEMENT_CNT"]));
				if ($arLineCnt = $arCntRes->GetNext()) {
					$arParams["LINE_ELEMENT_COUNT"] = $arLineCnt["XML_ID"];
					$bSetElementsLineRow = true;
				}
			}
			if ($sectionParent['UF_TABLE_PROPS'] && !$viewTableProps) {
                $viewTableProps = $sectionParent['UF_TABLE_PROPS'];
            }
			

			if ($section['DEPTH_LEVEL'] > 2) {
				if (!$typeTmpSKU || !$viewTmpFilter || !$arSection["DISPLAY"] || !$bSetElementsLineRow  || !$viewTableProps) {
					$sectionRoot = CMaxCache::CIBlockSection_GetList(array('CACHE' => array("MULTI" =>"N", "TAG" => CMaxCache::GetIBlockCacheTag($arParams["IBLOCK_ID"]))), array('GLOBAL_ACTIVE' => 'Y', "<=LEFT_BORDER" => $section["LEFT_MARGIN"], ">=RIGHT_BORDER" => $section["RIGHT_MARGIN"], "DEPTH_LEVEL" => 1, "IBLOCK_ID" => $arParams["IBLOCK_ID"]), false, array("ID", "IBLOCK_ID", "NAME", "UF_OFFERS_TYPE", 'UF_FILTER_VIEW', $arParams["SECTION_DISPLAY_PROPERTY"], "UF_LINE_ELEMENT_CNT", "UF_TABLE_PROPS", "UF_LINKED_BLOG", 'UF_BLOG_BOTTOM', 'UF_BLOG_WIDE', 'UF_BLOG_MOBILE', 'UF_LINKED_BANNERS', 'UF_BANNERS_BOTTOM', 'UF_BANNERS_WIDE', 'UF_BANNERS_MOBILE',));
					if ($sectionRoot['UF_OFFERS_TYPE'] && !$typeTmpSKU) {
						$typeTmpSKU = $sectionRoot['UF_OFFERS_TYPE'];
					}
					if ($sectionRoot['UF_FILTER_VIEW'] && !$viewTmpFilter) {
						$viewTmpFilter = $sectionRoot['UF_FILTER_VIEW'];
					}
					if ($sectionRoot['UF_LINKED_BLOG'] && !$linkedArticles) {
						$linkedArticles = $sectionRoot['UF_LINKED_BLOG'];
					}
					if ($sectionRoot['UF_BLOG_BOTTOM'] && !$linkedArticlesPos) {
						$linkedArticlesPos = 'bottom';
					}
					if ($sectionRoot['UF_BLOG_WIDE'] && !$linkedArticlesRows) {
						$linkedArticlesRows = $sectionRoot['UF_BLOG_WIDE'];
					}
					if ($sectionRoot['UF_BLOG_MOBILE'] && !$linkedArticlesRowsMobile) {
						$linkedArticlesRowsMobile = $sectionRoot['UF_BLOG_MOBILE'];
					}
					if ($sectionRoot['UF_LINKED_BANNERS'] && !$linkedBanners) {
						$linkedBanners = $sectionRoot['UF_LINKED_BANNERS'];
					}
					if ($sectionRoot['UF_BANNERS_BOTTOM'] && !$linkedBannersPos) {
						$linkedBannersPos = 'bottom';
					}
					if ($sectionRoot['UF_BANNERS_WIDE'] && !$linkedBannersRows) {
						$linkedBannersRows = $sectionRoot['UF_BANNERS_WIDE'];
					}
					if ($sectionRoot['UF_BANNERS_MOBILE'] && !$linkedBannersRowsMobile) {
						$linkedBannersRowsMobile = $sectionRoot['UF_BANNERS_MOBILE'];
					}
					if ($sectionRoot[$arParams["SECTION_DISPLAY_PROPERTY"]] && !$arSection["DISPLAY"]) {
						$arDisplayRes = CUserFieldEnum::GetList(array(), array("ID" => $sectionRoot[$arParams["SECTION_DISPLAY_PROPERTY"]]));
						if ($arDisplay = $arDisplayRes->GetNext()) {
							$arSection["DISPLAY"] = $arDisplay["XML_ID"];
						}
					}
					if ($sectionRoot["UF_LINE_ELEMENT_CNT"] && !$bSetElementsLineRow) {
						$arCntRes = CUserFieldEnum::GetList(array(), array("ID" => $sectionRoot["UF_LINE_ELEMENT_CNT"]));
						if ($arLineCnt = $arCntRes->GetNext()) {
							$arParams["LINE_ELEMENT_COUNT"] = $arLineCnt["XML_ID"];
							$bSetElementsLineRow = true;
						}
					}
					if ($sectionRoot['UF_TABLE_PROPS'] && !$viewTableProps) {
                        $viewTableProps = $sectionRoot['UF_TABLE_PROPS'];
                    }
				}
			}
		}
	}
	if($typeTmpSKU){
		$rsTypes = CUserFieldEnum::GetList(array(), array("ID" => $typeTmpSKU));
		if($arType = $rsTypes->Fetch()){
			$typeSKU = $arType['XML_ID'];
			$arTheme['TYPE_SKU']['VALUE'] = $typeSKU;
		}
	}
	if($viewTmpFilter){
		$rsViews = CUserFieldEnum::GetList(array(), array('ID' => $viewTmpFilter));
		if($arView = $rsViews->Fetch()){
			$viewFilter = $arView['XML_ID'];
			$arTheme['FILTER_VIEW']['VALUE'] = strtoupper($viewFilter);
		}
	}
	if ($viewTableProps) {
        $rsViews = CUserFieldEnum::GetList(array(), array('ID' => $viewTableProps));
        if ($arView = $rsViews->Fetch()) {
            $typeTableProps = strtolower($arView['XML_ID']);
        }
    }
}



$linerow = $arParams["LINE_ELEMENT_COUNT"];

if (!isset($linkedArticlesPos) || !$linkedArticlesPos) {
	$linkedArticlesPos = 'content';
}
if (!isset($linkedArticlesRows) || !$linkedArticlesRows) {
	$linkedArticlesRows = 1;
}
if (!isset($linkedArticlesRowsMobile) || !$linkedArticlesRowsMobile) {
	$linkedArticlesRowsMobile = 1;
}

if (!isset($linkedBannersPos) || !$linkedBannersPos) {
	$linkedBannersPos = 'content';
}
if (!isset($linkedBannersRows) || !$linkedBannersRows) {
	$linkedBannersRows = 1;
}
if (!isset($linkedBannersRowsMobile) || !$linkedBannersRowsMobile) {
	$linkedBannersRowsMobile = 1;
}

$bSimpleSectionTemplate = (isset($arSection["DISPLAY"]) && $arSection["DISPLAY"] == "simple");

if ($bSimpleSectionTemplate) {
	$APPLICATION->SetPageProperty("HIDE_LEFT_BLOCK", "Y");
	$APPLICATION->AddViewContent('right_block_class', 'simple_page ');
	unset($arParams['LANDING_POSITION']);

	$template = 'catalog_'.$arSection["DISPLAY"];

	$arParams["USE_PRICE_COUNT"] = "N";
	$bSetElementsLineRow = true;

	$arTheme['MOBILE_CATALOG_LIST_ELEMENTS_COMPACT']['VALUE'] = 'Y';
	$arTheme['TYPE_SKU']['VALUE'] = 'TYPE_2';
}?>

<?$bHideSideSectionBlock = ($arParams["SHOW_SIDE_BLOCK_LAST_LEVEL"] == "Y" && $iSectionsCount && $arParams["INCLUDE_SUBSECTIONS"] == "N");
if ($bHideSideSectionBlock) {
	$APPLICATION->SetPageProperty("HIDE_LEFT_BLOCK", "Y");
}?>

<?$bShowLeftBlock = (!$bSimpleSectionTemplate && ($APPLICATION->GetProperty("HIDE_LEFT_BLOCK") != "Y" && !($arTheme['HEADER_TYPE']['VALUE'] == 28 || $arTheme['HEADER_TYPE']['VALUE'] == 29)));?>
<?
	if($USER->IsAdmin())
	{
		//echo "<pre style='color:#02f702; background:#414354;'>";print_r($section);echo "</pre>";
	}

	$showSwitcher = false;
?><?php if(false) {?>


<div class="section-top-catalog-control iq-catalog-head">
	<div class="iq-catalog-head__amount">
		<div class="iq-catalog-head__amount__text">Выводить по:</div>
		<a class="iq-catalog-head__amount__value <?if((!$_COOKIE['page_count'] && !$_GET['page_count']) || $_COOKIE['page_count'] == 12 ):?>iq-catalog-head__amount__value--selected<?endif;?>" href="?page_count=12">12</a>
		<a class="iq-catalog-head__amount__value <?if( ($_COOKIE['page_count'] == 24 && !$_GET['page_count']) || $_GET['page_count'] == 24 ):?>iq-catalog-head__amount__value--selected<?endif;?>" href="?page_count=24">24</a>
		<a class="iq-catalog-head__amount__value <?if( ($_COOKIE['page_count'] == 48 && !$_GET['page_count']) || $_GET['page_count'] == 48 ):?>iq-catalog-head__amount__value--selected<?endif;?>" href="?page_count=48">48</a>
	</div>
	<?//print_r($arResult['VARIABLES']['SECTION_ID']);?>


	<div class="iq-catalog-head__sort">
		<?include_once(__DIR__."/sort.php");?>
	</div>

	<div class="iq-catalog-side-toggle">Открыть фильтры</div>


</div>
<?php } ?>

<?

global $arRegionLinkCatalog;
$arRegionLinkCatalog = array('!PROPERTY_SHOW_ON_CATALOG_PAGE' => false);

$APPLICATION->IncludeComponent(
	"bitrix:news.list", 
	"catalog_brands_slider", 
	array(
		"IBLOCK_TYPE" => "aspro_max_content",
		"IBLOCK_ID" => "68",
		"NEWS_COUNT" => "10",
		"SORT_BY1" => "SORT",
		"SORT_ORDER1" => "DESC",
		"SORT_BY2" => "SORT",
		"SORT_ORDER2" => "ASC",
		"FILTER_NAME" => "arRegionLinkCatalog",
		"FIELD_CODE" => array(
			0 => "PREVIEW_PICTURE",
			1 => "",
		),
		"PROPERTY_CODE" => array(
			0 => "SHOW_ON_CATALOG_PAGE",
			1 => "",
		),
		"CHECK_DATES" => "Y",
		"DETAIL_URL" => "",
		"AJAX_MODE" => "N",
		"AJAX_OPTION_JUMP" => "N",
		"AJAX_OPTION_STYLE" => "Y",
		"AJAX_OPTION_HISTORY" => "N",
		"CACHE_TYPE" => "A",
		"CACHE_TIME" => "36000000",
		"CACHE_FILTER" => "Y",
		"CACHE_GROUPS" => "N",
		"PREVIEW_TRUNCATE_LEN" => "",
		"ACTIVE_DATE_FORMAT" => "d.m.Y",
		"SET_TITLE" => "N",
		"SET_STATUS_404" => "N",
		"INCLUDE_IBLOCK_INTO_CHAIN" => "N",
		"ADD_SECTIONS_CHAIN" => "N",
		"HIDE_LINK_WHEN_NO_DETAIL" => "N",
		"PARENT_SECTION" => "",
		"PARENT_SECTION_CODE" => "",
		"DISPLAY_TOP_PAGER" => "N",
		"DISPLAY_BOTTOM_PAGER" => "N",
		"PAGER_TITLE" => "",
		"PAGER_SHOW_ALWAYS" => "N",
		"PAGER_TEMPLATE" => "",
		"PAGER_DESC_NUMBERING" => "N",
		"PAGER_DESC_NUMBERING_CACHE_TIME" => "3600",
		"PAGER_SHOW_ALL" => "N",
		"DISPLAY_DATE" => "Y",
		"DISPLAY_NAME" => "Y",
		"DISPLAY_PICTURE" => "N",
		"DISPLAY_PREVIEW_TEXT" => "N",
		"AJAX_OPTION_ADDITIONAL" => "",
		"COMPONENT_TEMPLATE" => "front_brands_slider",
		"SET_BROWSER_TITLE" => "N",
		"SET_META_KEYWORDS" => "N",
		"SET_META_DESCRIPTION" => "N",
		"SET_LAST_MODIFIED" => "N",
		"INCLUDE_SUBSECTIONS" => "Y",
		"STRICT_SECTION_CHECK" => "N",
		"TITLE_BLOCK" => "Популярные бренды",
		"TITLE_BLOCK_ALL" => "Все бренды",
		"ALL_URL" => "info/brands/",
		"PAGER_BASE_LINK_ENABLE" => "N",
		"SHOW_404" => "N",
		"MESSAGE_404" => ""
	),
	false
);
?>
<?if(!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();?>
<?// ТЗ п.12 + правки 27.11 п.14: блок NEW вверху раздела. Товары, выбранные у раздела в поле «Товары в блоке NEW (опт)» (UF_OPT_NEW_ITEMS);
// не выбраны — последние добавленные товары раздела с фото. Флажок «Скрыть блок «Новинки» (опт)» (UF_OPT_HIDE_NEW) — на раздел и все вложенные.
$bOptHideNew = false;
if ($arResult['VARIABLES']['SECTION_ID'] > 0) {
	$arChainIds = [];
	$rsChain = CIBlockSection::GetNavChain($arParams['IBLOCK_ID'], $arResult['VARIABLES']['SECTION_ID'], ['ID']);
	while ($arChain = $rsChain->Fetch()) $arChainIds[] = (int)$arChain['ID'];
	$bOptHideNew = $arChainIds && (bool)CIBlockSection::GetList([], ['IBLOCK_ID' => $arParams['IBLOCK_ID'], 'ID' => $arChainIds, 'UF_OPT_HIDE_NEW' => 1], false, ['ID'], ['nTopCount' => 1])->Fetch();
	// 25.12 п.58: «Новинки» только в основных категориях — разделы 1-го уровня и плитки главной (UF_OPT_MAIN), в остальных подразделах нет
	if (!$bOptHideNew && count($arChainIds) > 1) {
		$bOptHideNew = !CIBlockSection::GetList([], ['IBLOCK_ID' => $arParams['IBLOCK_ID'], 'ID' => $arResult['VARIABLES']['SECTION_ID'], 'UF_OPT_MAIN' => 1], false, ['ID'])->Fetch();
	}
}
if ($arResult['VARIABLES']['SECTION_ID'] > 0 && !$bOptHideNew && !CMax::checkAjaxRequest()) {
	include $_SERVER["DOCUMENT_ROOT"]."/catalog/_catalog_param.php";
	$arOptNewSect = CIBlockSection::GetList([], ['IBLOCK_ID' => $arParams['IBLOCK_ID'], 'ID' => $arResult['VARIABLES']['SECTION_ID']], false, ['ID', 'UF_OPT_NEW_ITEMS'])->Fetch();
	$arOptNewIds = array_values(array_filter(array_map('intval', (array)($arOptNewSect['UF_OPT_NEW_ITEMS'] ?? []))));
	$GLOBALS['arOptNewFilter'] = $arOptNewIds ? ['ID' => $arOptNewIds] : [['LOGIC' => 'OR', '!PREVIEW_PICTURE' => false, '!DETAIL_PICTURE' => false]];
	// 08.12 п.40: вид как «Новинки» на главной (заголовок + слайдер swiper-slide-product), было — зелёная плашка opt-new-cards
	\Bitrix\Main\Page\Asset::getInstance()->addCss(SITE_TEMPLATE_PATH."/vendor/css/carousel/swiper/swiper-bundle.min.css"); // как в /index.php
	\Bitrix\Main\Page\Asset::getInstance()->addJs(SITE_TEMPLATE_PATH."/vendor/js/carousel/swiper/swiper-bundle.min.js");
	ob_start();
	$APPLICATION->IncludeComponent("bitrix:catalog.section", "swiper-slide-product", array_merge($_catalog_param, [
		"SECTION_ID" => $arOptNewIds ? "" : $arResult['VARIABLES']['SECTION_ID'],
		"SHOW_ALL_WO_SECTION" => $arOptNewIds ? "Y" : "N",
		"FILTER_NAME" => "arOptNewFilter",
		"PAGE_ELEMENT_COUNT" => $arOptNewIds ? 20 : 12,
		"PROPERTY_CODE" => [],
	] + ($arOptNewIds ? ["ELEMENT_SORT_FIELD" => "SORT", "ELEMENT_SORT_ORDER" => "ASC"] : [])), false, ['HIDE_ICONS' => 'Y']);
	$sOptNewHtml = ob_get_clean();
	if (strpos($sOptNewHtml, 'swiper-slide') !== false && strpos($sOptNewHtml, 'catalog_item') !== false) {?><section class="section-catalog opt-section opt-section--new"><div class="head-section"><div class="head-section__left"><h2 class="title-section">Новинки</h2></div></div><?=$sOptNewHtml?></section><?}
}?>
	<?if($arResult['VARIABLES']['SECTION_ID'] == 256 || $arResult['VARIABLES']['SECTION_ID'] == 548 || $arResult['VARIABLES']['SECTION_ID'] == 544):?>
		<div class="section-top-catalog-control iq-catalog-head j-cat-center">
			<?$showSwitcher = true;?>
				<div class="iq-catalog-head__amount">
					<div class="iq-catalog-head__amount__text">Выводить по:</div>
					<a class="iq-catalog-head__amount__value <?if((!$_COOKIE['page_count'] && !$_GET['page_count']) || $_COOKIE['page_count'] == 12 ):?>iq-catalog-head__amount__value--selected<?endif;?>" href="?page_count=12">12</a>
					<a class="iq-catalog-head__amount__value <?if( ($_COOKIE['page_count'] == 24 && !$_GET['page_count']) || $_GET['page_count'] == 24 ):?>iq-catalog-head__amount__value--selected<?endif;?>" href="?page_count=24">24</a>
					<a class="iq-catalog-head__amount__value <?if( ($_COOKIE['page_count'] == 48 && !$_GET['page_count']) || $_GET['page_count'] == 48 ):?>iq-catalog-head__amount__value--selected<?endif;?>" href="?page_count=48">48</a>
				</div>
			<div class="iq-catalog-head__toggle">
				<div class="iq-catalog-head__toggle__item iq-catalog-head__toggle__item--selected" data-iq-catalog="1">Товары</div>
				<a class="iq-catalog-head__toggle__item" data-iq-catalog="2" href="/collections/plitka/">Коллекции</a>
			</div>	
			<div class="iq-catalog-head__sort">
				<div class="control-price">
					<a href="?price_type=RETAIL" <?= $priceType == 'RETAIL' ? 'class="active"' : '' ?>>Розница</a> |
					<a href="?price_type=OPT" <?= $priceType == 'OPT' ? 'class="active"' : '' ?>>Опт</a>
				</div>
				<?include_once(__DIR__."/sort.php");?>
			</div>
			<div class="iq-catalog-side-toggle">Открыть фильтры</div>
		</div>
	<?endif;?>

<div class="topic__heading iq-catalog-title opt-catalog-title">
	<h1 id="pagetitle"><?$APPLICATION->ShowTitle(false)?></h1>
</div>
<?$APPLICATION->ShowViewContent('top_content_5');?>

<div class="main-catalog-wrapper clearfix iq-catalog-grid">

	<?if($bShowLeftBlock):?>
		<?CMax::ShowPageType('left_block');?>
	<?endif;?>

	<div class="iq-catalog-main section-content-wrapper <?=($bShowLeftBlock ? 'with-leftblock' : '');?>">
		<div class="topic">
			<div class="topic__inner ">
<?php
$hlblockId = 7;

$sectionId = $arResult['VARIABLES']['SECTION_ID']; 

if ($sectionId > 0 && \Bitrix\Main\Loader::includeModule('highloadblock')) {
    $hlblock = HL\HighloadBlockTable::getById($hlblockId)->fetch();
    $entity = HL\HighloadBlockTable::compileEntity($hlblock);
    $entityClass = $entity->getDataClass();

    $rsData = $entityClass::getList([
        "select" => ["UF_NAME", "UF_LINK", "UF_CATALOG_LINK"],
        "filter" => ["UF_CATALOG_LINK" => $sectionId],
        "order" => ["UF_NAME" => "ASC"]
    ]);


    $tags = [];
    while ($item = $rsData->fetch()) {
        $tags[] = $item;
    }

    if (!empty($tags)): ?>
        <div class="iq-popular-category">
            <span class="iq-popular-title">популярные подборки:</span>
            <div class="iq-popular-tags">
                <?php foreach ($tags as $index => $tag): ?>
                    <a href="<?= htmlspecialchars($tag['UF_LINK']) ?>" class="iq-popular-tag <?= $index >= 8 ? 'hidden' : '' ?>">
                        <?= htmlspecialchars($tag['UF_NAME']) ?>
                    </a>
                <?php endforeach; ?>
                <?php if (count($tags) > 8): ?>
                    <a href="#" class="iq-popular-show-more" onclick="$('.iq-popular-tag.hidden').removeClass('hidden');$(this).hide();return false;">показать еще</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif;
} ?>
			</div>
		</div>
		<?
		$SectionsParents = getSectionsParents($arResult['VARIABLES']['SECTION_ID']);
		if(isset($SectionsParents[1237])){
		?>
		<div class="add-filter-sizes">
			<div class="section-compact-list">
				<div class="row margin0 flexbox js-add-filter-sizes-list"></div>
			</div>
		</div>
		<? } ?>
		<div class="section-top-catalog-control iq-catalog-head">
			<div class="iq-catalog-count-product">Товаров <span>(<?$APPLICATION->ShowViewContent('more_text_title');?>)</span></div>
			<div class="iq-catalog-head__sort">
				<?include_once(__DIR__."/sort.php");?>
			</div>
			<div class="iq-catalog-side-toggle">Открыть фильтры</div>
		</div>
		<?



		if($section)
		{
			if(!empty($section['UF_TEXT_TOP']))
				echo '<div class="uf_top_description__section">' . $section['UF_TEXT_TOP'] . '</div>';
			?>

			<?$this->SetViewTarget("section_bnr_h1_content");?>
				<?if($section[$arParams['SECTION_BG']]):?>
					<div class="section-banner-top">
						<div class="section-banner-top__picture" style="background: url(<?=CFile::GetPath($section[$arParams['SECTION_BG']])?>) center/cover no-repeat;"></div>
					</div>
				<?endif;?>
			<?$this->EndViewTarget();?>

			<?if($section[$arParams['SECTION_BG']]):?>
				<?global $dopClass;
					$dopClass .= ' has-secion-banner';
					if(!$section['UF_SECTION_BG_DARK'])
						$dopClass .= ' light-menu-color';?>
				<div class="js-banner" data-class="<?=$dopClass?>"></div>
			<?endif;?>
		<?}
		else{
			\Bitrix\Iblock\Component\Tools::process404(
				""
				,($arParams["SET_STATUS_404"] === "Y")
				,($arParams["SET_STATUS_404"] === "Y")
				,($arParams["SHOW_404"] === "Y")
				,$arParams["FILE_404"]
			);
		}

		if($arRegion)
		{
			if($arRegion['LIST_PRICES'])
			{
				if(reset($arRegion['LIST_PRICES']) != 'component')
					$arParams['PRICE_CODE'] = array_keys($arRegion['LIST_PRICES']);
			}
			if($arRegion['LIST_STORES'])
			{
				if(reset($arRegion['LIST_STORES']) != 'component')
					$arParams['STORES'] = $arRegion['LIST_STORES'];
			}
		}

		if($arParams['LIST_PRICES'])
		{
			foreach($arParams['LIST_PRICES'] as $key => $price)
			{
				if(!$price)
					unset($arParams['LIST_PRICES'][$key]);
			}
		}

		if($arParams['STORES'])
		{
			foreach($arParams['STORES'] as $key => $store)
			{
				if(!$store)
					unset($arParams['STORES'][$key]);
			}
		}
		
		$NextSectionID = $arSection["ID"];?>
		<?if($arParams["USE_SHARE"] == "Y" && $arSection):?>
			<?$this->SetViewTarget('product_share');?>
				<?\Aspro\Functions\CAsproMax::showShareBlock('top')?>
			<?$this->EndViewTarget();?>
		<?endif;?>
		<?$this->SetViewTarget('dop_banner');?>
		<div class="dop_banner_wrap">
			<div class="row">
				<div class="col-md-6"><img class="img-fluid" src="<?=CFile::GetPath($section['UF_DOP_BANNER']);?>"></div>
				<div class="col-md-6"><?=$section['UF_DOP_TEXT_BANNER']?></div>
			</div>
		</div>

		
		<?$this->EndViewTarget();?>
		<?
		//seo
		$catalogInfoIblockId = CMaxCache::$arIBlocks[SITE_ID]["aspro_max_catalog"]["aspro_max_catalog_info"][0];
		if($catalogInfoIblockId && !$bSimpleSectionTemplate){
			/*fix*/
			$current_url =  $APPLICATION->GetCurDir();
			$real_url = $current_url;
			$current_url =  str_replace(array('%25', '&quot;', '&#039;'), array('%', '"', "'"), $current_url); // for utf-8 fix some problem
			$encode_current_url = urlencode($current_url);
			$gaps_encode_current_url = str_replace(' ', '%20', $current_url);
			$encode_current_url_slash = str_replace(array('%2F', '+'), array('/', '%20'), $encode_current_url);
			$urldecodedCP = iconv("windows-1251", "utf-8//IGNORE", $current_url);
			$urldecodedCP_slash = str_replace(array('%2F'), array('/'), rawurlencode($urldecodedCP));
			$replacements = array('"' ,'%27', '%20', '%21', '%2A', '%27', '%28', '%29', '%3B', '%3A', '%40', '%26', '%3D', '%2B', '%24', '%2C', '%3F', '%23', '%5B', '%5D');// for fix some problem  with spec chars in prop
			$entities = array("&quot;", '&#039;', ' ', '!', '*', "'", "(", ")", ";", ":", "@", "&", "=", "+", "$", ",", "?", "#", "[", "]");
			$replacedSpecChar = str_replace($entities, $replacements, $current_url);
			/**/

			$arSeoItems = CMaxCache::CIBLockElement_GetList(array('SORT' => 'ASC', 'CACHE' => array("MULTI" => "Y", "TAG" => CMaxCache::GetIBlockCacheTag($catalogInfoIblockId))), array("IBLOCK_ID" => $catalogInfoIblockId, "ACTIVE" => "Y", "PROPERTY_FILTER_URL" => array($real_url, $current_url, $gaps_encode_current_url, $urldecodedCP_slash, $encode_current_url_slash, $replacedSpecChar)), false, false, array("ID", "IBLOCK_ID", "PROPERTY_FILTER_URL", "PROPERTY_LINK_REGION"));
			$arSeoItem = $arTmpRegionsLanding = array();
			if($arSeoItems)
			{
				$iLandingItemID = 0;
				//$current_url =  $APPLICATION->GetCurDir();
				//$url = urldecode(str_replace(' ', '+', $current_url));
				foreach($arSeoItems as $arItem)
				{
					if(!is_array($arItem['PROPERTY_LINK_REGION_VALUE']))
						$arItem['PROPERTY_LINK_REGION_VALUE'] = (array)$arItem['PROPERTY_LINK_REGION_VALUE'];

					if(!$arSeoItem)
					{
						//$urldecoded = urldecode($arItem["PROPERTY_FILTER_URL_VALUE"]);
						//$urldecodedCP = iconv("utf-8", "windows-1251//IGNORE", $urldecoded);
						//if($urldecoded == $url || $urldecoded == $current_url || $urldecodedCP == $current_url)
						//{
							if($arItem['PROPERTY_LINK_REGION_VALUE'])
							{
								if($arRegion && in_array($arRegion['ID'], $arItem['PROPERTY_LINK_REGION_VALUE']))
									$arSeoItem = $arItem;
							}
							else
							{
								$arSeoItem = $arItem;
							}

							if($arSeoItem)
							{
								$iLandingItemID = $arSeoItem['ID'];
								$arSeoItem = CMaxCache::CIBLockElement_GetList(array('SORT' => 'ASC', 'CACHE' => array("MULTI" => "N", "TAG" => CMaxCache::GetIBlockCacheTag($catalogInfoIblockId))), array("IBLOCK_ID" => $catalogInfoIblockId, "ID" => $iLandingItemID), false, false, array("ID", "IBLOCK_ID", "NAME", "PREVIEW_TEXT", "DETAIL_PICTURE", "PROPERTY_FILTER_URL", "PROPERTY_LINK_REGION", "PROPERTY_FORM_QUESTION", "PROPERTY_SECTION_SERVICES", "PROPERTY_TIZERS", "PROPERTY_SECTION", "DETAIL_TEXT", "PROPERTY_I_ELEMENT_PAGE_TITLE", "PROPERTY_I_ELEMENT_PREVIEW_PICTURE_FILE_ALT", "PROPERTY_I_ELEMENT_PREVIEW_PICTURE_FILE_TITLE", "PROPERTY_I_SKU_PAGE_TITLE", "PROPERTY_I_SKU_PREVIEW_PICTURE_FILE_ALT", "PROPERTY_I_SKU_PREVIEW_PICTURE_FILE_TITLE", "ElementValues"));

								$arIBInheritTemplates = array(
									"ELEMENT_PAGE_TITLE" => $arSeoItem["PROPERTY_I_ELEMENT_PAGE_TITLE_VALUE"],
									"ELEMENT_PREVIEW_PICTURE_FILE_ALT" => $arSeoItem["PROPERTY_I_ELEMENT_PREVIEW_PICTURE_FILE_ALT_VALUE"],
									"ELEMENT_PREVIEW_PICTURE_FILE_TITLE" => $arSeoItem["PROPERTY_I_ELEMENT_PREVIEW_PICTURE_FILE_TITLE_VALUE"],
									"SKU_PAGE_TITLE" => $arSeoItem["PROPERTY_I_SKU_PAGE_TITLE_VALUE"],
									"SKU_PREVIEW_PICTURE_FILE_ALT" => $arSeoItem["PROPERTY_I_SKU_PREVIEW_PICTURE_FILE_ALT_VALUE"],
									"SKU_PREVIEW_PICTURE_FILE_TITLE" => $arSeoItem["PROPERTY_I_SKU_PREVIEW_PICTURE_FILE_TITLE_VALUE"],
								);

								\Aspro\Max\Smartseo\General\Smartseo::disallowNoindexRule(true);
							}
						//}
					}

					if($arItem['PROPERTY_LINK_REGION_VALUE'])
					{
						if(!$arRegion || !in_array($arRegion['ID'], $arItem['PROPERTY_LINK_REGION_VALUE']))
							$arTmpRegionsLanding[] = $arItem['ID'];
					}
				}
			}

			if ($arSeoItems && $bHideSideSectionBlock) {
				$arSeoItems = [];
			}
		}

		if($arRegion)
		{
			if($arRegion["LIST_STORES"] && $arParams["HIDE_NOT_AVAILABLE"] == "Y")
			{
				if($arParams['STORES']){					
					if(CMax::checkVersionModule('18.6.200', 'iblock')){
						$arStoresFilter = array(
							'STORE_NUMBER' => $arParams['STORES'],
							'>STORE_AMOUNT' => 0,
						);						
					}
					else{
						if(count($arParams['STORES']) > 1){
							$arStoresFilter = array('LOGIC' => 'OR');
							foreach($arParams['STORES'] as $storeID)
							{
								$arStoresFilter[] = array(">CATALOG_STORE_AMOUNT_".$storeID => 0);
							}
						}
						else{
							foreach($arParams['STORES'] as $storeID)
							{
								$arStoresFilter = array(">CATALOG_STORE_AMOUNT_".$storeID => 0);
							}
						}
					}

					$arTmpFilter = array('!TYPE' => array('2', '3'));
					if($arStoresFilter){
						if(!CMax::checkVersionModule('18.6.200', 'iblock') && count($arStoresFilter) > 1){
							$arTmpFilter[] = $arStoresFilter;
						}
						else{
							$arTmpFilter = array_merge($arTmpFilter, $arStoresFilter);
						}

						$GLOBALS[$arParams["FILTER_NAME"]][] = array(
							'LOGIC' => 'OR',
							array('TYPE' => array('2','3')),
							$arTmpFilter,
						);
						
					}
				}
			}
			$arParams["USE_REGION"] = "Y";

			$GLOBALS[$arParams['FILTER_NAME']]['IBLOCK_ID'] = $arParams['IBLOCK_ID'];
			if(CMax::GetFrontParametrValue('REGIONALITY_FILTER_ITEM') == 'Y' && CMax::GetFrontParametrValue('REGIONALITY_FILTER_CATALOG') == 'Y'){
				$GLOBALS[$arParams['FILTER_NAME']]['PROPERTY_LINK_REGION'] = $arRegion['ID'];
			}
			CMax::makeElementFilterInRegion($GLOBALS[$arParams['FILTER_NAME']]);
		}

		/* hide compare link from module options */
		if(CMax::GetFrontParametrValue('CATALOG_COMPARE') == 'N')
			$arParams["USE_COMPARE"] = 'N';
		/**/

		$arParams['DISPLAY_WISH_BUTTONS'] = CMax::GetFrontParametrValue('CATALOG_DELAY');
		?>
		<?
			if(!in_array("DETAIL_PAGE_URL", (array)$arParams["LIST_OFFERS_FIELD_CODE"]))
				$arParams["LIST_OFFERS_FIELD_CODE"][] = "DETAIL_PAGE_URL";

			if ($bUseModuleProps){
				$arSKU = CCatalogSKU::GetInfoByProductIBlock($arParams['IBLOCK_ID']);
				$arParams['OFFERS_CART_PROPERTIES'] = \Bitrix\Catalog\Product\PropertyCatalogFeature::getBasketPropertyCodes($arSKU['IBLOCK_ID'], ['CODE' => 'Y']);
			}
		?>

		<?$arTransferParams = array(
			"SHOW_ABSENT" => $arParams["SHOW_ABSENT"],
			"HIDE_NOT_AVAILABLE_OFFERS" => $arParams["HIDE_NOT_AVAILABLE_OFFERS"],
			"PRICE_CODE" => $arParams["PRICE_CODE"],
			"OFFER_TREE_PROPS" => $arParams["OFFER_TREE_PROPS"],
			"OFFER_SHOW_PREVIEW_PICTURE_PROPS" => $arParams["OFFER_SHOW_PREVIEW_PICTURE_PROPS"],
			"CACHE_TIME" => $arParams["CACHE_TIME"],
			"CONVERT_CURRENCY" => $arParams["CONVERT_CURRENCY"],
			"CURRENCY_ID" => $arParams["CURRENCY_ID"],
			"OFFERS_SORT_FIELD" => $arParams["OFFERS_SORT_FIELD"],
			"OFFERS_SORT_ORDER" => $arParams["OFFERS_SORT_ORDER"],
			"OFFERS_SORT_FIELD2" => $arParams["OFFERS_SORT_FIELD2"],
			"OFFERS_SORT_ORDER2" => $arParams["OFFERS_SORT_ORDER2"],
			"LIST_OFFERS_LIMIT" => $arParams["LIST_OFFERS_LIMIT"],
			"CACHE_GROUPS" => $arParams["CACHE_GROUPS"],
			"LIST_OFFERS_PROPERTY_CODE" => $arParams["LIST_OFFERS_PROPERTY_CODE"],
			"SHOW_DISCOUNT_TIME" => $arParams["SHOW_DISCOUNT_TIME"],
			"SHOW_COUNTER_LIST" => $arParams["SHOW_COUNTER_LIST"],
			"PRICE_VAT_INCLUDE" => $arParams["PRICE_VAT_INCLUDE"],
			"USE_PRICE_COUNT" => $arParams["USE_PRICE_COUNT"],
			"SHOW_MEASURE" => $arParams["SHOW_MEASURE"],
			"SHOW_OLD_PRICE" => $arParams["SHOW_OLD_PRICE"],
			"SHOW_DISCOUNT_PERCENT" => $arParams["SHOW_DISCOUNT_PERCENT"],
			"SHOW_DISCOUNT_PERCENT_NUMBER" => $arParams["SHOW_DISCOUNT_PERCENT_NUMBER"],
			"USE_REGION" => $arParams["USE_REGION"],
			"STORES" => $arParams["STORES"],
			"DEFAULT_COUNT" => $arParams["DEFAULT_COUNT"],
			"BASKET_URL" => $arParams["BASKET_URL"],
			"SHOW_GALLERY" => $arParams["SHOW_GALLERY"],
			"MAX_GALLERY_ITEMS" => $arParams["MAX_GALLERY_ITEMS"],
			"OFFERS_CART_PROPERTIES" => $arParams["OFFERS_CART_PROPERTIES"],
			"PRODUCT_PROPERTIES" => $arParams["PRODUCT_PROPERTIES"],
			"PARTIAL_PRODUCT_PROPERTIES" => $arParams["PARTIAL_PRODUCT_PROPERTIES"],
			"ADD_PROPERTIES_TO_BASKET" => $arParams["ADD_PROPERTIES_TO_BASKET"],
			"SHOW_ONE_CLICK_BUY" => $arParams["SHOW_ONE_CLICK_BUY"],
			"SHOW_DISCOUNT_TIME_EACH_SKU" => $arParams["SHOW_DISCOUNT_TIME_EACH_SKU"],
			"SHOW_ARTICLE_SKU" => $arParams["SHOW_ARTICLE_SKU"],
			"SHOW_POPUP_PRICE" => CMax::GetFrontParametrValue('SHOW_POPUP_PRICE'),
			"ADD_PICT_PROP" => $arParams["ADD_PICT_PROP"],
			"ADD_DETAIL_TO_SLIDER" => $arParams["DETAIL_ADD_DETAIL_TO_SLIDER"],
			"OFFER_ADD_PICT_PROP" => $arParams["OFFER_ADD_PICT_PROP"],
			"PRODUCT_QUANTITY_VARIABLE" => $arParams["PRODUCT_QUANTITY_VARIABLE"],
			"IBINHERIT_TEMPLATES" => $arSeoItem ? $arIBInheritTemplates : array(),
			"DISPLAY_COMPARE" => CMax::GetFrontParametrValue('CATALOG_COMPARE'),
			"DISPLAY_WISH_BUTTONS" => $arParams["DISPLAY_WISH_BUTTONS"],
		);?>

		<?$bContolAjax = (isset($_SERVER["HTTP_X_REQUESTED_WITH"]) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == "xmlhttprequest" && isset($_GET["control_ajax"]) && $_GET["control_ajax"] == "Y" );?>
		<?// section elements?>
		<?
		// print_r($arParams);

		?>
		
		<div class="full-width__items js_wrapper_items<?=($arTheme["LAZYLOAD_BLOCK_CATALOG"]["VALUE"] == "Y" ? ' with-load-block' : '')?>" data-params='<?=str_replace('\'', '"', CUtil::PhpToJSObject($arTransferParams, false))?>'>
			<div class="js-load-wrapper">

				<?if($bContolAjax):?>
					<?$APPLICATION->RestartBuffer();?>
				<?endif;?>
					<?//print_r($arParams["SECTION_ELEMENTS_TYPE_VIEW"]);?>
				
				<?@include_once('page_blocks/'.$arParams["SECTION_ELEMENTS_TYPE_VIEW"].'.php');?>

				<?if($bContolAjax):?>
					<?die();?>
				<?endif;?>
			</div>
		</div>
		<?CMax::get_banners_position('CONTENT_BOTTOM');
		global $bannerContentBottom;
		$bannerContentBottom = true;
		?>
		<?CMax::checkBreadcrumbsChain($arParams, $arSection);?>
		<?$APPLICATION->AddHeadScript(SITE_TEMPLATE_PATH.'/js/jquery.history.js');?>
	</div>

</div>

<!-- list section -->
<?
	if($USER->IsAdmin())
	{
		//echo "<pre style='color:#02f702; background:#414354;'>";print_r($arResult['VARIABLES']['SECTION_CODE_PATH']);echo "</pre>";
	}
$haystack = $arResult['VARIABLES']['SECTION_CODE_PATH'];
$needle   = 'plitka';
$pos      = strripos($haystack, $needle);

if ($pos !== false):
	GLOBAL $arrFilterElementsCollection; $arrFilterElementsCollection = array("PROPERTY" => array("HIT" => 436));
?>
<?php if(false) {?>
<div class="content_wrapper_block " style="margin-bottom: 50px;">

	<div class="card-related">
			<div class="card-tab-title">
				<div class="card-tab-title__text">Хит продаж</div>
			</div>
			<?$APPLICATION->IncludeComponent(
				"bitrix:catalog.section",
				"catalog_block",
				Array(
					"ACTION_VARIABLE" => "action",
					"ADD_PICT_PROP" => "MORE_PHOTO",
					"ADD_PROPERTIES_TO_BASKET" => "Y",
					"ADD_SECTIONS_CHAIN" => "N",
					"ADD_TO_BASKET_ACTION" => "ADD",
					"AJAX_MODE" => "N",
					"AJAX_OPTION_ADDITIONAL" => "",
					"AJAX_OPTION_HISTORY" => "N",
					"AJAX_OPTION_JUMP" => "N",
					"AJAX_OPTION_STYLE" => "Y",
					"BACKGROUND_IMAGE" => "UF_BACKGROUND_IMAGE",
					"BASKET_URL" => "/personal/basket.php",
					"BRAND_PROPERTY" => "BRAND_REF",
					"BROWSER_TITLE" => "-",
					"CACHE_FILTER" => "N",
					"CACHE_GROUPS" => "Y",
					"CACHE_TIME" => "36000000",
					"CACHE_TYPE" => "A",
					"COMPATIBLE_MODE" => "Y",
					"CONVERT_CURRENCY" => "Y",
					"CURRENCY_ID" => "RUB",
					"CUSTOM_FILTER" => "",
					"DATA_LAYER_NAME" => "dataLayer",
					"DETAIL_URL" => "",
					"DISABLE_INIT_JS_IN_COMPONENT" => "N",
					"DISCOUNT_PERCENT_POSITION" => "bottom-right",
					"DISPLAY_BOTTOM_PAGER" => "N",
					"DISPLAY_TOP_PAGER" => "N",
					"ELEMENT_SORT_FIELD" => "shows",
					"ELEMENT_SORT_FIELD2" => "id",
					"ELEMENT_SORT_ORDER" => "asc",
					"ELEMENT_SORT_ORDER2" => "desc",
					"ENLARGE_PRODUCT" => "PROP",
					"ENLARGE_PROP" => "NEWPRODUCT",
					"FILTER_NAME" => "arrFilterElementsCollection",
					"HIDE_NOT_AVAILABLE" => "N",
					"HIDE_NOT_AVAILABLE_OFFERS" => "N",
					"IBLOCK_ID" => $arParams['IBLOCK_ID'],
					"IBLOCK_TYPE" => "aspro_max_catalog",
					"INCLUDE_SUBSECTIONS" => "Y",
					"LABEL_PROP" => array("NEWPRODUCT"),
					"LABEL_PROP_MOBILE" => array(),
					"LABEL_PROP_POSITION" => "top-left",
					"LAZY_LOAD" => "Y",
					"LINE_ELEMENT_COUNT" => "8",
					"LOAD_ON_SCROLL" => "N",
					"MESSAGE_404" => "",
					"MESS_BTN_ADD_TO_BASKET" => "В корзину",
					"MESS_BTN_BUY" => "Купить",
					"MESS_BTN_DETAIL" => "Подробнее",
					"MESS_BTN_LAZY_LOAD" => "Показать ещё",
					"MESS_BTN_SUBSCRIBE" => "Подписаться",
					"MESS_NOT_AVAILABLE" => "Нет в наличии",
					"META_DESCRIPTION" => "-",
					"META_KEYWORDS" => "-",
					"OFFERS_CART_PROPERTIES" => array("ARTNUMBER","COLOR_REF","SIZES_SHOES","SIZES_CLOTHES"),
					"OFFERS_FIELD_CODE" => array("",""),
					"OFFERS_LIMIT" => "5",
					"OFFERS_PROPERTY_CODE" => array("COLOR_REF","SIZES_SHOES","SIZES_CLOTHES",""),
					"OFFERS_SORT_FIELD" => "sort",
					"OFFERS_SORT_FIELD2" => "id",
					"OFFERS_SORT_ORDER" => "asc",
					"OFFERS_SORT_ORDER2" => "desc",
					"OFFER_ADD_PICT_PROP" => "MORE_PHOTO",
					"OFFER_TREE_PROPS" => array("COLOR_REF","SIZES_SHOES","SIZES_CLOTHES"),
					"PAGER_BASE_LINK_ENABLE" => "N",
					"PAGER_DESC_NUMBERING" => "N",
					"PAGER_DESC_NUMBERING_CACHE_TIME" => "36000",
					"PAGER_SHOW_ALL" => "N",
					"PAGER_SHOW_ALWAYS" => "N",
					"PAGER_TEMPLATE" => ".default",
					"PAGER_TITLE" => "Товары",
					"PAGE_ELEMENT_COUNT" => "4",
					"PARTIAL_PRODUCT_PROPERTIES" => "N",
					"PRICE_CODE" => array("BASE"),
					"PRICE_VAT_INCLUDE" => "Y",
					"PRODUCT_BLOCKS_ORDER" => "price,props,sku,quantityLimit,quantity,buttons,compare",
					"PRODUCT_DISPLAY_MODE" => "Y",
					"PRODUCT_ID_VARIABLE" => "id",
					"PRODUCT_PROPERTIES" => array("NEWPRODUCT","MATERIAL"),
					"PRODUCT_PROPS_VARIABLE" => "prop",
					"PRODUCT_QUANTITY_VARIABLE" => "",
					"PRODUCT_ROW_VARIANTS" => "[{'VARIANT':'2','BIG_DATA':false},{'VARIANT':'2','BIG_DATA':false},{'VARIANT':'2','BIG_DATA':true}]",
					"PRODUCT_SUBSCRIPTION" => "Y",
					"PROPERTY_CODE" => array("NEWPRODUCT",""),
					"PROPERTY_CODE_MOBILE" => array(),
					"RCM_PROD_ID" => $_REQUEST["PRODUCT_ID"],
					"RCM_TYPE" => "personal",
					"SECTION_CODE" => "",
					"SECTION_ID" => "256",
					"SECTION_ID_VARIABLE" => "SECTION_ID",
					"SECTION_URL" => "",
					"SECTION_USER_FIELDS" => array("",""),
					"SEF_MODE" => "N",
					"SET_BROWSER_TITLE" => "N",
					"SET_LAST_MODIFIED" => "N",
					"SET_META_DESCRIPTION" => "N",
					"SET_META_KEYWORDS" => "N",
					"SET_STATUS_404" => "N",
					"SET_TITLE" => "N",
					"SHOW_404" => "N",
					"SHOW_ALL_WO_SECTION" => "N",
					"SHOW_CLOSE_POPUP" => "N",
					"SHOW_DISCOUNT_PERCENT" => "Y",
					"SHOW_FROM_SECTION" => "N",
					"SHOW_MAX_QUANTITY" => "N",
					"SHOW_OLD_PRICE" => "N",
					"SHOW_PRICE_COUNT" => "1",
					"SHOW_SLIDER" => "Y",
					"SLIDER_INTERVAL" => "3000",
					"SLIDER_PROGRESS" => "N",
					"TEMPLATE_THEME" => "blue",
					"USE_ENHANCED_ECOMMERCE" => "Y",
					"USE_MAIN_ELEMENT_SECTION" => "N",
					"USE_PRICE_COUNT" => "N",
					"USE_PRODUCT_QUANTITY" => "N"
				)
			);?>
	</div>
</div>
<?php } ?>
	<!-- end list section -->

<?endif;?>
<?$tablePropsView = $typeTableProps ?? strtolower(CMax::GetFrontParametrValue('SHOW_TABLE_PROPS'));?>
<?if ( $tablePropsView === "cols" ):?>
    <?$APPLICATION->AddHeadScript(SITE_TEMPLATE_PATH.'/js/tableScroller.js');?>
	<?$APPLICATION->SetAdditionalCSS(SITE_TEMPLATE_PATH.'/css/blocks/scroller.css');?>
<?endif;?>
<?
$bTopHeaderOpacity = false;

if( isset($arTheme['HEADER_TYPE']['LIST'][ $arTheme['HEADER_TYPE']['VALUE'] ]['ADDITIONAL_OPTIONS'])  && isset($arTheme['HEADER_TYPE']['LIST'][ $arTheme['HEADER_TYPE']['VALUE'] ]['ADDITIONAL_OPTIONS']['TOP_HEADER_OPACITY']) ) {
	$bTopHeaderOpacity = $arTheme['HEADER_TYPE']['LIST'][ $arTheme['HEADER_TYPE']['VALUE'] ]['ADDITIONAL_OPTIONS']['TOP_HEADER_OPACITY']['VALUE'] == 'Y';
}

if ($bTopHeaderOpacity && $section[$arParams['SECTION_BG']]) {
	global $dopBodyClass;
	$dopBodyClass .= ' top_header_opacity';
}

CMax::setCatalogSectionDescription(
	array(
		'FILTER_NAME' => $arParams['FILTER_NAME'],
		'CACHE_TYPE' => $arParams['CACHE_TYPE'],
		'CACHE_TIME' => $arParams['CACHE_TIME'],
		'SECTION_ID' => $arSection['ID'],
		'SHOW_SECTION_DESC' => $arParams['SHOW_SECTION_DESC'],
		'SEO_ITEM' => $arSeoItem,
	)
);
