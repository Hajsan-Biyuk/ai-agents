<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();?>
<?$this->setFrameMode(true);?>
<?global $arTheme, $APPLICATION, $arSectionFilter;?>
<?$APPLICATION->AddViewContent('right_block_class', 'catalog_page ');

$APPLICATION->AddHeadString('<meta name="robots" content="index, follow">',true);
?>

<?$arSectionFilter = array('IBLOCK_ID' => $arParams['IBLOCK_ID']);
CMax::makeSectionFilterInRegion($arSectionFilter);?>

<?// region filter for to count elements
if(
	$GLOBALS['arRegion'] &&
	$GLOBALS['arTheme']['USE_REGIONALITY']['VALUE'] === 'Y' &&
	$GLOBALS['arTheme']['USE_REGIONALITY']['DEPENDENT_PARAMS']['REGIONALITY_FILTER_ITEM']['VALUE'] === 'Y'
){
	// unrem this for hide empty sections without region`s products
	//$arSectionFilter['PROPERTY'] = array('LINK_REGION' => $GLOBALS['arRegion']['ID']);

	$arSectionFilter['PROPERTY_LINK_REGION'] = $GLOBALS['arRegion']['ID'];
}?>

<?$sViewElementTemplate = ($arParams["SECTIONS_TYPE_VIEW"] == "FROM_MODULE" ? $arTheme["CATALOG_PAGE_SECTIONS"]["VALUE"] : $arParams["SECTIONS_TYPE_VIEW"]);?>
<?$bShowLeftBlock = ($arTheme["LEFT_BLOCK_CATALOG_ROOT"]["VALUE"] == "Y" && !defined("ERROR_404") && !($arTheme['HEADER_TYPE']['VALUE'] == 28 || $arTheme['HEADER_TYPE']['VALUE'] == 29));?>
<?$APPLICATION->SetPageProperty("HIDE_LEFT_BLOCK", ( $bShowLeftBlock ? 'N' : 'Y' ) );?>
<div class="main-catalog-wrapper">
	<div class="section-content-wrapper <?=($bShowLeftBlock ? 'with-leftblock' : '');?>">
		<?// п.8 правок 03.12: все разделы верхнего уровня плитками, как на главной (раньше — 3 плитки инфоблока 82 «Меню каталога»)
$GLOBALS['arOptRootFilter'] = ['DEPTH_LEVEL' => 1]; // шаблон выполняется внутри функции — фильтр компоненту только через $GLOBALS
$APPLICATION->IncludeComponent("bitrix:catalog.section.list", "main_categories", [
	"IBLOCK_TYPE" => "1c_catalog",
	"IBLOCK_ID" => "80",
	"SECTION_ID" => "",
	"TOP_DEPTH" => "1",
	"FILTER_NAME" => "arOptRootFilter",
	"SECTION_URL" => "/catalog/#SECTION_CODE_PATH#/",
	"SECTION_FIELDS" => ["NAME", "PICTURE", "SORT"],
	"SECTION_USER_FIELDS" => ["UF_OPT_MAIN_NAME"],
	"COUNT_ELEMENTS" => "N",
	"ADD_SECTIONS_CHAIN" => "N",
	"OPT_ALL" => "Y", // все разделы, без плашки «Показать всё» (она ведёт сюда же)
	"CACHE_TYPE" => "A", "CACHE_TIME" => "36000", "CACHE_GROUPS" => "N", "CACHE_FILTER" => "Y",
], false, ["HIDE_ICONS" => "N"]);
unset($GLOBALS['arOptRootFilter']);?>
		<div style="display:none;">
		<?@include_once('page_blocks/'.$sViewElementTemplate.'.php');?>
		</div>
		<?CMax::get_banners_position('CONTENT_BOTTOM');
		global $bannerContentBottom;
		$bannerContentBottom = true;
		?>
	</div>
	<?if($bShowLeftBlock):?>
		<?CMax::ShowPageType('left_block');?>
	<?endif;?>
</div>
