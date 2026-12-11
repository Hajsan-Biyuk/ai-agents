<?php
	if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();
	
	setSessionParams();
	
	CJSCore::Init(array("fx"));
	$curPage = $APPLICATION->GetCurPage(true);

	$curPage_temp = explode('/', $curPage);
	if($curPage_temp[1] == 'personal') \Bitrix\Main\UI\Extension::load("ui.bootstrap4");

	if(isset($_GET["theme"]) && in_array($_GET["theme"], array("blue", "green", "yellow", "red"))){
		COption::SetOptionString("main", "wizard_eshop_bootstrap_theme_id", $_GET["theme"], false, SITE_ID);
	}
	$theme = COption::GetOptionString("main", "wizard_eshop_bootstrap_theme_id", "green", SITE_ID);

	use Bitrix\Main\Page\Asset;
	
	Asset::getInstance()->addString('<meta charset="UTF-8"/>');
	Asset::getInstance()->addString('<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1"/>');
	Asset::getInstance()->addString('<meta name="format-detection" content="telephone=no"/>');
	Asset::getInstance()->addString('<meta http-equiv="X-UA-Compatible" content="IE=edge"/>');
	// shortcut: сайт в тестовом режиме — не индексировать; при запуске убрать эти 2 строки и бегущую строку .test-ticker ниже
	header('X-Robots-Tag: noindex, nofollow');
	Asset::getInstance()->addString('<meta name="robots" content="noindex, nofollow"/>');
	
	Asset::getInstance()->addCss(TMPL_URL . '/libs/bootstrap/bootstrap-grid.css');
	Asset::getInstance()->addCss(TMPL_URL . '/libs/fontawesome-free-5.12.0-web/css/all.min.css');
	Asset::getInstance()->addCss(TMPL_URL . '/libs/fancybox-master/dist/jquery.fancybox.min.css');
	Asset::getInstance()->addCss(TMPL_URL . '/libs/ion.rangeSlider-master/css/ion.rangeSlider.min.css');

	Asset::getInstance()->addCss(TMPL_URL . '/libs/slick-1.5.9/slick/slick.css');
	//Asset::getInstance()->addCss(TMPL_URL . '/libs/slick-1.5.9/slick/slick-theme.css');
	
	Asset::getInstance()->addCss(TMPL_URL . '/css/fonts.css?v='.time());
	Asset::getInstance()->addCss(TMPL_URL . '/css/main.css?v='.time());
	Asset::getInstance()->addCss(TMPL_URL . '/css/media.css?v='.time());
	Asset::getInstance()->addCss(TMPL_URL . '/css/app.css?v='.time());
	
	Asset::getInstance()->addJs(TMPL_URL . '/libs/jquery/jquery-3.6.0.min.js');
	Asset::getInstance()->addJs(TMPL_URL . '/js/source.js'); // Sheer: источник трафика для заявок в Telegram (tz_src)
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <title><?$APPLICATION->ShowTitle()?></title>
	<link rel="shortcut icon" type="image/png" href="<?=SITE_DIR?>favicon.png" />
	
	<? $APPLICATION->ShowHead(); ?>
	
	<script>
		var template = {
			'url_theme' : '<?=TMPL_URL?>',
		}
	</script>
	
</head>
<body>
	<div id="panel"><? $APPLICATION->ShowPanel(); ?></div>
	<div class="wrapper <?//=(strpos($curPage, '/catalog/') !== false ? 'wrapper_catalog ' : '') . ($curPage != SITE_DIR . 'index.php' ? 'wrapper_page' : '') ?>">
		<div class="wrapper-page">
			<div class="fixed-buttons">
				<a href="#modal-login" class="fixed-buttons__btn fancybox">
					<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><g clip-path="url(#clip0_2_392)"><path d="M4 22C4 19.8783 4.84285 17.8434 6.34315 16.3431C7.84344 14.8429 9.87827 14 12 14C14.1217 14 16.1566 14.8429 17.6569 16.3431C19.1571 17.8434 20 19.8783 20 22H18C18 20.4087 17.3679 18.8826 16.2426 17.7574C15.1174 16.6321 13.5913 16 12 16C10.4087 16 8.88258 16.6321 7.75736 17.7574C6.63214 18.8826 6 20.4087 6 22H4ZM12 13C8.685 13 6 10.315 6 7C6 3.685 8.685 1 12 1C15.315 1 18 3.685 18 7C18 10.315 15.315 13 12 13ZM12 11C14.21 11 16 9.21 16 7C16 4.79 14.21 3 12 3C9.79 3 8 4.79 8 7C8 9.21 9.79 11 12 11Z" fill="#1A0D00" /></g><defs><clipPath id="clip0_2_392"><rect width="24" height="24" fill="white" /></clipPath></defs></svg>
				</a>
				<div class="fixed-buttons__btn open-search">
					<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><g clip-path="url(#clip0_3_35)"><path d="M18.031 16.617L22.314 20.899L20.899 22.314L16.617 18.031C15.0237 19.3082 13.042 20.0029 11 20C6.032 20 2 15.968 2 11C2 6.032 6.032 2 11 2C15.968 2 20 6.032 20 11C20.0029 13.042 19.3082 15.0237 18.031 16.617ZM16.025 15.875C17.2941 14.5699 18.0029 12.8204 18 11C18 7.132 14.867 4 11 4C7.132 4 4 7.132 4 11C4 14.867 7.132 18 11 18C12.8204 18.0029 14.5699 17.2941 15.875 16.025L16.025 15.875Z" fill="#1A0D00"></path></g><defs><clipPath id="clip0_3_35"><rect width="24" height="24" fill="white"></rect></clipPath></defs></svg>
					<i class="fal fa-times"></i>
				</div>
				<a href="#" class="fixed-buttons__btn">
					<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><g clip-path="url(#clip0_2_411)"><path d="M12.001 4.529C14.35 2.42 17.98 2.49 20.243 4.757C22.505 7.025 22.583 10.637 20.479 12.993L11.999 21.485L3.52101 12.993C1.41701 10.637 1.49601 7.019 3.75701 4.757C6.02201 2.493 9.64501 2.417 12.001 4.529ZM18.827 6.17C17.327 4.668 14.907 4.607 13.337 6.017L12.002 7.215L10.666 6.018C9.09101 4.606 6.67601 4.668 5.17201 6.172C3.68201 7.662 3.60701 10.047 4.98001 11.623L12 18.654L19.02 11.624C20.394 10.047 20.319 7.665 18.827 6.17Z" fill="#1A0D00" /></g><defs><clipPath id="clip0_2_411"><rect width="24" height="24" fill="white" /></clipPath></defs></svg>
				</a>
				<a href="#" class="fixed-buttons__btn">
					<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><g clip-path="url(#clip0_2_410)"><path d="M4 16V4H2V2H5C5.26522 2 5.51957 2.10536 5.70711 2.29289C5.89464 2.48043 6 2.73478 6 3V15H18.438L20.438 7H8V5H21.72C21.872 5 22.022 5.03466 22.1586 5.10134C22.2952 5.16801 22.4148 5.26495 22.5083 5.38479C22.6019 5.50462 22.6668 5.6442 22.6983 5.79291C22.7298 5.94162 22.7269 6.09555 22.69 6.243L20.19 16.243C20.1358 16.4592 20.011 16.6512 19.8352 16.7883C19.6595 16.9255 19.4429 17 19.22 17H5C4.73478 17 4.48043 16.8946 4.29289 16.7071C4.10536 16.5196 4 16.2652 4 16ZM6 23C5.46957 23 4.96086 22.7893 4.58579 22.4142C4.21071 22.0391 4 21.5304 4 21C4 20.4696 4.21071 19.9609 4.58579 19.5858C4.96086 19.2107 5.46957 19 6 19C6.53043 19 7.03914 19.2107 7.41421 19.5858C7.78929 19.9609 8 20.4696 8 21C8 21.5304 7.78929 22.0391 7.41421 22.4142C7.03914 22.7893 6.53043 23 6 23ZM18 23C17.4696 23 16.9609 22.7893 16.5858 22.4142C16.2107 22.0391 16 21.5304 16 21C16 20.4696 16.2107 19.9609 16.5858 19.5858C16.9609 19.2107 17.4696 19 18 19C18.5304 19 19.0391 19.2107 19.4142 19.5858C19.7893 19.9609 20 20.4696 20 21C20 21.5304 19.7893 22.0391 19.4142 22.4142C19.0391 22.7893 18.5304 23 18 23Z" fill="#1A0D00" /></g><defs><clipPath id="clip0_2_410"><rect width="24" height="24" fill="white" /></clipPath></defs></svg>
				</a>
			</div>
			<div class="sidebar">
				<div class="sidebar__content">
					<div class="logo-wrap">
						<a href="/" class="logo">
							<img src="<?=TMPL_URL?>/img/logo.svg" alt="Детали для сельского хозяйства">
						</a>
					</div>
					<?$APPLICATION->IncludeComponent("bitrix:main.include", "", ["AREA_FILE_SHOW" => "file", "PATH" => SITE_DIR."include/header-catalog-menu.php"], false, ['HIDE_ICONS' => 'Y']);?>
				</div>
			</div>
			<div class="menu-overlay"></div>
			<div class="search-overlay"></div>
			<div class="content">
				<div class="test-ticker"><div class="test-ticker__track"><? for ($i = 0; $i < 16; $i++) { ?><span<?=$i ? ' aria-hidden="true"' : ''?>>Сайт работает в тестовом режиме</span><? } ?></div></div>
				<header class="header">
					<div class="container">
						<div class="header__wrapper">
							<div class="logo-wrap">
								<a href="/" class="logo">
									<img src="<?=TMPL_URL?>/img/logo.svg" alt="Детали для сельского хозяйства">
								</a>
							</div>
							<nav class="nav">
								<?$APPLICATION->IncludeComponent("bitrix:menu", ".default", ["ALLOW_MULTI_SELECT" => "N", "DELAY" => "N", "MAX_LEVEL" => "1", "MENU_THEME" => "site", "ROOT_MENU_TYPE" => "top", "USE_EXT" => "N"]);?>
							</nav>
							<div class="search-main">
							<?$APPLICATION->IncludeComponent(
								"arturgolubev:search.title",
								"", Array(
									"SHOW_INPUT" => "Y",
									"INPUT_ID" => "title-search-input",
									"CONTAINER_ID" => "title-search",
									"PRICE_CODE" => array("BASE"),
									"PRICE_VAT_INCLUDE" => "Y",
									"PREVIEW_TRUNCATE_LEN" => "150",
									"SHOW_PREVIEW" => "Y",
									"PREVIEW_WIDTH" => "80",
									"PREVIEW_HEIGHT" => "80",
									"CONVERT_CURRENCY" => "Y",
									"CURRENCY_ID" => "RUB",
									"PAGE" => "#SITE_DIR#catalog/",
									"NUM_CATEGORIES" => "1",
									"TOP_COUNT" => "10",
									"ORDER" => "date",
									"USE_LANGUAGE_GUESS" => "Y",
									"CHECK_DATES" => "Y",
									"SHOW_OTHERS" => "Y",
									"CATEGORY_0" => array("iblock_catalog"),
									"CATEGORY_0_iblock_catalog" => array("all"),
									"CATEGORY_0_TITLE" => "Каталог",
								)
							);?>
							</div>
							<?$APPLICATION->IncludeComponent(
								"bitrix:sale.basket.basket.line",
								"header_links",
								Array(
									"HIDE_ON_BASKET_PAGES" => "N",
									"PATH_TO_AUTHORIZE" => "",
									"PATH_TO_BASKET" => SITE_DIR."personal/cart/",
									"PATH_TO_ORDER" => SITE_DIR."personal/order/make/",
									"PATH_TO_PERSONAL" => SITE_DIR."personal/",
									"PATH_TO_PROFILE" => SITE_DIR."personal/",
									"PATH_TO_REGISTER" => SITE_DIR."login/",
									"POSITION_FIXED" => "N",
									"SHOW_AUTHOR" => "N",
									"SHOW_EMPTY_VALUES" => "Y",
									"SHOW_NUM_PRODUCTS" => "N",
									"SHOW_PERSONAL_LINK" => "N",
									"SHOW_REGISTRATION" => "N",
									"SHOW_TOTAL_PRICE" => "N",
									"SHOW_PRODUCTS" => "N",
								),
								false,
								array('HIDE_ICONS' => 'Y')
							);?>
							<a href="tel:<?=preg_replace('/[^0-9+]/', '', \COption::GetOptionString("askaron.settings", "UF_PHONE"))?>" class="phone-mobile"><i class="fas fa-phone-alt"></i></a>
							<div class="sandwich">
								<div class="sw-topper"></div>
								<div class="sw-bottom"></div>
								<div class="sw-footer"></div>
							</div>
						</div>
					</div>
				</header>
				<?=($curPage_temp[1] == 'personal' ? '<section class="page-personal"><div class="container">' : '')?>