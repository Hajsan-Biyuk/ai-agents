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
	$ugpNy = ugpNewYear(); // новогоднее оформление — галочка в «Настройках сайта»

	use Bitrix\Main\Page\Asset;

	Asset::getInstance()->addString('<meta charset="UTF-8"/>');
	Asset::getInstance()->addString('<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1"/>');
	Asset::getInstance()->addString('<meta name="format-detection" content="telephone=no"/>');

	Asset::getInstance()->addCss(TMPL_URL . '/libs/bootstrap/bootstrap-grid.css');
	Asset::getInstance()->addCss(TMPL_URL . '/libs/fontawesome-free-5.12.0-web/css/all.min.css');
	Asset::getInstance()->addCss(TMPL_URL . '/libs/fancybox-master/dist/jquery.fancybox.min.css');

	Asset::getInstance()->addCss(TMPL_URL . '/libs/slick-1.5.9/slick/slick.css');

	Asset::getInstance()->addCss(TMPL_URL . '/css/fonts.css');
	Asset::getInstance()->addCss(TMPL_URL . '/css/main.css?v='.time());
	Asset::getInstance()->addCss(TMPL_URL . '/css/media.css?v='.time());
	Asset::getInstance()->addCss(TMPL_URL . '/css/app.css?v='.time());
	if($ugpNy) Asset::getInstance()->addCss(TMPL_URL . '/css/ny.css?v=' . filemtime(TMPL_PATH . '/css/ny.css'));
	
	Asset::getInstance()->addJs(TMPL_URL . '/libs/jquery/jquery-3.6.0.min.js');
	Asset::getInstance()->addJs(TMPL_URL . '/js/source.js'); // источник трафика для заявок в Telegram
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <title><?$APPLICATION->ShowTitle()?></title>
	<link rel="icon" href="https://ug-profile.ru/favicon.svg" type="image/svg+xml">
	<? $APPLICATION->ShowHead(); ?>

	<script>
		var template = {
			'url_theme' : '<?=TMPL_URL?>',
		}
	</script>
	<meta name="yandex-verification" content="1d804feeb61bf1a7" />
</head>
<body>
	<div id="panel"><? $APPLICATION->ShowPanel(); ?></div>
	<div class="wrapper wrapper_newyear <?=($curPage != SITE_DIR.'index.php' ? 'wrapper_page' : '')?><?=($ugpNy ? ' ugp-ny' : '')?>">
		<div class="btn-calculator-wrap default">
			<div class="container">
				<a href="/calculator_test/" class="btn-calculator"><img src="<?=TMPL_URL?>/img/ic_calculator.svg" alt="alt">Онлайн расчет</a>
			</div>
		</div>
		<header class="header">
			<div class="container">
				<div class="header__wrapper">
					<span class="sandwich">
						<span class="sw-topper"></span>
						<span class="sw-bottom"></span>
						<span class="sw-footer"></span>
					</span>
					<div class="header__left">
						<a href="/" class="logo">
							<img src="<?=TMPL_URL?>/img/logo.svg" alt="alt">
						</a>
						<? $cityFrame = cityFrame("city_header"); // город из сессии не кладём в композитный кеш ?>
						<div class="location-main" id="city_header">
							<? $CurrentCity = getCurrentCityInfo(); ?>
							<div class="location-main__value"><?=$CurrentCity['NAME']?></div>
							<div class="location-drodown">
								<?$APPLICATION->IncludeComponent("bitrix:main.include", "", ["AREA_FILE_SHOW" => "file", "PATH" => SITE_DIR."include/location-drodown.php"], false, ['HIDE_ICONS' => 'Y']);?>
							</div>
						</div>
						<? if($cityFrame){ $cityFrame->beginStub(); ?>
						<div class="location-main" id="city_header"><div class="location-main__value">Ваш город</div><div class="location-drodown"></div></div>
						<? $cityFrame->end(); } ?>
					</div>
					<?$APPLICATION->IncludeComponent("bitrix:main.include", "", ["AREA_FILE_SHOW" => "file", "PATH" => SITE_DIR."include/header-menu-main.php"], false, ['HIDE_ICONS' => 'Y']);?>
					<div class="header__right">
						<a href="mailto:<?=\COption::GetOptionString( "askaron.settings", "UF_EMAIL")?>" class="link-simple hidden-mob"><?=\COption::GetOptionString( "askaron.settings", "UF_EMAIL")?></a>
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
					</div>
				</div>
			</div>
			<div class="menu-mobile">
				<?$APPLICATION->IncludeComponent("bitrix:main.include", "", ["AREA_FILE_SHOW" => "file", "PATH" => SITE_DIR."include/header-menu-main-mobile.php"], false, ['HIDE_ICONS' => 'Y']);?>
				<? $cityFrameMobile = cityFrame("city_header_mobile"); ?>
				<div class="location-main" id="city_header_mobile">
					<div class="location-main__value"><?=getCurrentCityInfo()['NAME']?></div>
					<div class="location-drodown">
						<?$APPLICATION->IncludeComponent("bitrix:main.include", "", ["AREA_FILE_SHOW" => "file", "PATH" => SITE_DIR."include/location-drodown.php"], false, ['HIDE_ICONS' => 'Y']);?>
					</div>
				</div>
				<? if($cityFrameMobile){ $cityFrameMobile->beginStub(); ?>
				<div class="location-main" id="city_header_mobile"><div class="location-main__value">Ваш город</div><div class="location-drodown"></div></div>
				<? $cityFrameMobile->end(); } ?>
				<div class="header__contacts">
					<a href="mailto:<?=\COption::GetOptionString( "askaron.settings", "UF_EMAIL")?>" class="link-simple"><?=\COption::GetOptionString( "askaron.settings", "UF_EMAIL")?></a>
					<a href="#modal-callback" class="btn-main fancybox"><img src="<?=TMPL_URL?>/img/phone.svg" alt="alt">Обратный звонок</a>
				</div>
			</div>
			<div class="menu-overlay"></div>
		</header>
		<?=($curPage_temp[1] == 'personal' ? '<section class="page-personal"><div class="container">' : '')?>