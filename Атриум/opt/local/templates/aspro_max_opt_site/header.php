<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();?>
<?// 02.12 обмен 1С вынес подразделы «Сантехники» в корень каталога — старые адреса /catalog/santekhnika/… ведём на новые
if (strpos($_SERVER['REQUEST_URI'], '/catalog/santekhnika/') === 0) LocalRedirect('/catalog/' . substr($_SERVER['REQUEST_URI'], strlen('/catalog/santekhnika/')), true, '301 Moved permanently');?>
<?include __DIR__."/inn_register.php";?>
<?if($_GET["debug"] == "y")
	error_reporting(E_ERROR | E_PARSE);
IncludeTemplateLangFile(__FILE__);
global $APPLICATION, $arRegion, $arSite, $arTheme, $bIndexBot, $bIframeMode;
$arSite = CSite::GetByID(SITE_ID)->Fetch();
$htmlClass = ($_REQUEST && isset($_REQUEST['print']) ? 'print' : false);
$bIncludedModule = (\Bitrix\Main\Loader::includeModule("aspro.max"));

$subject = $_SERVER['REQUEST_URI'];
$pattern = '/\/\/+/';
$countReplace = 0;
$replaced_url = preg_replace($pattern, '/', $subject, -1, $countReplace);
if ($countReplace > 0)
	LocalRedirect($replaced_url, false, '301 Moved Permanently');




global $USER;
// По умолчанию: вошедшим — В2В, гостям — РРЦ (01.12). При входе/выходе выбор сбрасывается — init_opt_price_switch.php
if(!isset($_SESSION['switch_price'])) $_SESSION['switch_price'] = $USER->IsAuthorized() ? 'N' : 'Y';
$bg_red_switch_price = "";
if($USER->IsAuthorized()){
	$arGroups = CUser::GetUserGroup($USER->GetID());
	$arGroupAvalaible = [9, 11];
	if(array_intersect($arGroupAvalaible, $arGroups)){
		$bg_red_switch_price = ((isset($_SESSION['switch_price']) && $_SESSION['switch_price'] == 'Y') ? '' : 'bg-red-switch-price');
	}
}


//unset($_SESSION['BX_CML2_IMPORT']['NS']);




?>

<?include_once($_SERVER['DOCUMENT_ROOT'].'/redirect.php');?>
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="<?=LANGUAGE_ID?>" lang="<?=LANGUAGE_ID?>" <?=($htmlClass ? 'class="'.$htmlClass.'"' : '')?> <?=($bIncludedModule ? CMax::getCurrentHtmlClass() : '')?>>
<head>
	<title><?$APPLICATION->ShowTitle()?></title>
<meta name="theme-color" content="#fff">
	<?
		$APPLICATION->ShowMeta("viewport");
		$APPLICATION->ShowMeta("HandheldFriendly");
		$APPLICATION->ShowMeta("SKYPE_TOOLBAR");
		$APPLICATION->ShowMeta("apple-mobile-web-app-status-bar-style");

		/*
		$APPLICATION->ShowMeta('#ffffff', 'theme-color');
		$APPLICATION->ShowMeta('#ffffff', 'msapplication-navbutton-color', true);
		$APPLICATION->ShowMeta('#ffffff', 'apple-mobile-web-app-status-bar-style');
		*/

		//$APPLICATION->ShowMeta('keywords');
		$APPLICATION->ShowMeta('description');
		$APPLICATION->ShowMeta("robots");
		$APPLICATION->ShowCSS(true);
		$APPLICATION->ShowHeadStrings();
		$APPLICATION->ShowHeadScripts();
		
		//$APPLICATION->SetPageProperty('canonical', $arResult["CANONICAL_PAGE_URL"]);
		$APPLICATION->ShowProperty('custom_canonical');
	?>
	<?$APPLICATION->AddHeadString('<script>BX.message('.CUtil::PhpToJSObject( $MESS, false ).')</script>', true);?>
	<?$APPLICATION->SetAdditionalCSS("/local/templates/aspro_max_opt_site/css/common.css");?>
	<?$APPLICATION->SetAdditionalCSS("/local/templates/aspro_max_opt_site/css/chosen.min.css");?>
	<?$APPLICATION->SetAdditionalCSS("/local/templates/aspro_max_opt_site/css/iq.css");?>
	<?/* стили страниц редизайна: каталог и карточка товара */?>
	<?$APPLICATION->SetAdditionalCSS("/local/templates/aspro_max_opt_site/css/opt-catalog.css");?>
	<?$APPLICATION->SetAdditionalCSS("/local/templates/aspro_max_opt_site/css/opt-card.css");?>
	<?$APPLICATION->AddHeadScript('/local/templates/aspro_max_opt_site/js/magnific.js');?>
	<?$APPLICATION->AddHeadScript('/local/templates/aspro_max_opt_site/js/chosen.jquery.min.js');?>
	<?$APPLICATION->AddHeadScript('/local/templates/aspro_max_opt_site/js/slick.js');?>
	<?$APPLICATION->AddHeadScript('/local/templates/aspro_max_opt_site/js/typed.js-master/lib/typed.js');?>
	<?//$APPLICATION->AddHeadScript('/bitrix/templates/aspro_max_opt_site/js/app.js');?>
	<?if($bIncludedModule)
		CMax::Start(SITE_ID);?>
	<?include_once(str_replace('//', '/', $_SERVER['DOCUMENT_ROOT'].'/'.SITE_DIR.'include/header_include/head.php'));?>
	<meta name="yandex-verification" content="939d39f59fa421e3" />
	<meta name="yandex-verification" content="9963928061876cb4" />
	<meta name="yandex-verification" content="e26a17ce374b1491" />
	<meta name="yandex-verification" content="375c30cbff2871a5" />
	<meta name="google-site-verification" content="i3dQnyiNP9mKdkZ3gNVMco5gJ1WOT3ZzmOVnEaa4H3A" />
	<? if ($APPLICATION->GetCurPage(false) === '/info/'){?>
		<meta name="robots" content="noindex" />
	<?}

	include_once($_SERVER['DOCUMENT_ROOT'].'/metacanonical.php');

	$arr_no_pagination=[
		'/',
		'/company/vozvrat-i-obmen/',
		'/company/sovety-po-vyboru/',
		'/blog/',
		'/company/dlya-dizaynerov/',
		'/company/licenses/',
		'/company/sotrudnichestvo/',
		'/dostavka-i-oplata/',
		'/contacts/',
		'/contacts/stores/',
		'/politika-konfidencialnosti/',
	];

	if( (array_search($APPLICATION->GetCurPage(),$arr_no_pagination)!==false) && $_GET['PAGEN_2']){?>
		<meta name="robots" content="noindex, nofollow" />
	<?}
	?>
	<script src="https://forma.tinkoff.ru/static/onlineScript.js"></script>

	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fancyapps/ui/dist/fancybox.css" />
	<script src="https://cdn.jsdelivr.net/npm/@fancyapps/ui/dist/fancybox.umd.js"></script>
</head>
<?$bIndexBot = $bIncludedModule ? CMax::checkIndexBot() : false;?>
<body class="<?=($bIndexBot ? "wbot" : "");?> site_<?=SITE_ID?> <?=($bIncludedModule ? CMax::getCurrentBodyClass() : '')?> common <?=$bg_red_switch_price?>" id="main" data-site="<?=SITE_DIR?>" itemscope itemtype="https://schema.org/WebPage"><?/*itemscope itemtype="http://schema.org/ImageObject"*/?>
	<link itemprop="url" href="https://atriumceramic.ru<?=$APPLICATION->GetCurPage();?>"/>
	
	<div style="display:none" itemscope itemtype="https://schema.org/WPHeader">
    <span itemprop="name"><?$APPLICATION->ShowTitle()?></span>
    <span itemprop="description"><?$APPLICATION->ShowProperty('description');?></span>
    	<div itemscope itemtype="https://schema.org/ImageObject">
        	<a href="https://<?=$_SERVER['HTTP_HOST'];?>" rel="home">
           		<img itemprop="image" src="https://<?=$_SERVER['HTTP_HOST'];?>/upload/CMax/576/a3ct5wwthm2r4las3hnfz22yxjvq6uid.svg" alt="Логотип Атриум">
        	</a>
    	</div>
	</div>
	

	<?if(!$bIncludedModule):?>
		<?$APPLICATION->SetTitle(GetMessage("ERROR_INCLUDE_MODULE_ASPRO_MAX_TITLE"));?>
		<center><?$APPLICATION->IncludeFile(SITE_DIR."include/error_include_module.php");?></center></body></html><?die();?>
	<?endif;?>
	<?include_once(str_replace('//', '/', $_SERVER['DOCUMENT_ROOT'].'/'.SITE_DIR.'include/header_include/body_top.php'));?>
	<?$arTheme = $APPLICATION->IncludeComponent("aspro:theme.max", ".default", array("COMPONENT_TEMPLATE" => ".default"), false, array("HIDE_ICONS" => "Y"));?>
	<?include_once('defines.php');?>
	<?CMax::SetJSOptions();?>
	<?include_once(str_replace('//', '/', $_SERVER['DOCUMENT_ROOT'].'/'.SITE_DIR.'include/header_include/under_wrapper1.php'));?>
	<div class="wrapper1 <?=($isIndex && $isShowIndexLeftBlock ? "with_left_block" : "");?> <?=CMax::getCurrentPageClass();?> <?$APPLICATION->AddBufferContent(array('CMax', 'getCurrentThemeClasses'))?>  ">
		<?include_once(str_replace('//', '/', $_SERVER['DOCUMENT_ROOT'].'/'.SITE_DIR.'include/header_include/top_wrapper1.php'));?>
	<?
	// Получаем текущий раздел
	$currentDir = $APPLICATION->GetCurDir();
	$hideMenu = false;

	// Проверяем условия
	if (!$USER->IsAuthorized() && (strpos($currentDir, '/catalog/') === 0 || strpos($currentDir, '/personal/') === 0)) {
		//$isHideLeftBlock = true;
		//$isShowIndexLeftBlock = false;
	}	
	// $isHideLeftBlock = true;
	/*<div class="warning-container">
			<div class="container">
				Уважаемые покупатели! В связи с нестабильностью курса валют цены на некоторые товары могут не совпадать!<br> Актуальность цены вы всегда можете уточнить у менеджера по телефону.
			</div>
		</div>*/?>
		<div class="wraps hover_<?=$arTheme["HOVER_TYPE_IMG"]["VALUE"];?>" id="content">
			<?include_once(str_replace('//', '/', $_SERVER['DOCUMENT_ROOT'].'/'.SITE_DIR.'include/header_include/top_wraps.php'));?>
			<?if($isIndex):?>
				<?$APPLICATION->ShowViewContent('front_top_big_banner');?>
				<div class="wrapper_inner front <?=($isShowIndexLeftBlock ? "" : "wide_page");?> <?=$APPLICATION->ShowViewContent('wrapper_inner_class')?>">
			<?elseif(!$isWidePage):?>
				<div class="wrapper_inner <?=($isHideLeftBlock ? "wide_page" : "");?> <?=$APPLICATION->ShowViewContent('wrapper_inner_class')?>">
			<?endif;?>
				<div class="container_inner clearfix <?=$APPLICATION->ShowViewContent('container_inner_class')?>">
				<?if(($isIndex && ($isShowIndexLeftBlock || $bActiveTheme)) || (!$isIndex && !$isHideLeftBlock)):?>
					<div class="right_block <?=(defined("ERROR_404") ? "error_page" : "");?> wide_<?=CMax::ShowPageProps("HIDE_LEFT_BLOCK");?> <?=$APPLICATION->ShowViewContent('right_block_class')?>">
				<?endif;?>
					<div class="middle <?=($is404 ? 'error-page' : '');?> <?=$APPLICATION->ShowViewContent('middle_class')?>">
						<?CMax::get_banners_position('CONTENT_TOP');?>
						<?if(!$isIndex):?>
							<div class="container">
								<?//h1?>
								<?if($isHideLeftBlock && !$isWidePage):?>
									<div class="maxwidth-theme">
								<?endif;?>
						<?endif;?>
						<?CMax::checkRestartBuffer();?>
