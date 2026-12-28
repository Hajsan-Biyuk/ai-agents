<?php
	if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();
	
	require_once __DIR__ . '/mob/on.php'; // мобильная версия 12.2026: флаг pksMob()
	setSessionParams();

	// SEO: дубль главной /index.php -> 301 на / (только GET без параметров)
	if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
		&& (string)($_SERVER['QUERY_STRING'] ?? '') === ''
		&& parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) === '/index.php') {
		LocalRedirect('/', false, '301 Moved permanently');
	}

	if (!function_exists('pksPickupInfo')) {
		function pksPickupInfo(): array {
			$code = function_exists('getCurrentCity') ? (string)getCurrentCity() : '';
			$all = [
				'krasnodar' => [
					'address' => 'станица Новотитаровская, улица Привокзальная, 22',
					'hours' => 'будни с 08:00 до 17:00',
				],
				'simferopol' => [
					'address' => '11 км Московского шоссе, улица Внешняя, 28',
					'hours' => 'будни с 09:00 до 18:00, суббота с 09:00 до 12:00',
				],
				'mariupol' => [
					'address' => 'улица Меламеда, 30, база «Марвей»',
					'hours' => 'будни с 08:00 до 17:00, суббота с 08:00 до 13:00',
				],
			];
			if (!isset($all[$code])) {
				$host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
				if (strpos($host, 'simferopol.') === 0) {
					$code = 'simferopol';
				} elseif (strpos($host, 'mariupol.') === 0) {
					$code = 'mariupol';
				} else {
					$code = 'krasnodar';
				}
			}
			return $all[$code];
		}
	}

	CJSCore::Init(array("fx"));
	$curPage = $APPLICATION->GetCurPage(true);

	$curPage_temp = explode('/', $curPage);
	if($curPage_temp[1] == 'personal') \Bitrix\Main\UI\Extension::load("ui.bootstrap4");

	$theme = COption::GetOptionString("main", "wizard_eshop_bootstrap_theme_id", "red", SITE_ID);

	use Bitrix\Main\Page\Asset;
	
	Asset::getInstance()->addString('<meta charset="UTF-8"/>');
	Asset::getInstance()->addString('<meta name="viewport" content="width=device-width, initial-scale=1"/>');
	Asset::getInstance()->addString('<meta name="format-detection" content="telephone=no"/>');
	Asset::getInstance()->addString('<meta http-equiv="X-UA-Compatible" content="IE=edge"/>');
	
	Asset::getInstance()->addCss(TMPL_URL . '/libs/bootstrap/bootstrap-grid.css');
	Asset::getInstance()->addCss(TMPL_URL . '/libs/fontawesome-free-5.12.0-web/css/all.min.css');
	Asset::getInstance()->addCss(TMPL_URL . '/libs/fancybox-master/dist/jquery.fancybox.min.css');
	Asset::getInstance()->addCss(TMPL_URL . '/libs/ion.rangeSlider-master/css/ion.rangeSlider.min.css');
	Asset::getInstance()->addCss(TMPL_URL . '/libs/slick-1.5.9/slick/slick.css');
	
	Asset::getInstance()->addCss(TMPL_URL . '/css/fonts.css?v=1.3');
	Asset::getInstance()->addCss(TMPL_URL . '/css/main.css?v='.(int)@filemtime($_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/css/main.css'));
	Asset::getInstance()->addCss(TMPL_URL . '/css/media.css?v='.(int)@filemtime($_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/css/media.css'));
	Asset::getInstance()->addCss(TMPL_URL . '/css/app.css?v='.(int)@filemtime($_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/css/app.css'));
	// Новогоднее оформление: галочка UF_NEW_YEAR в «Настройках сайта» (askaron.settings); ?ny_preview=1 / 0 — посмотреть без галочки.
	if (isset($_GET['ny_preview']) ? $_GET['ny_preview'] === '1' : \COption::GetOptionString('askaron.settings', 'UF_NEW_YEAR') == '1') Asset::getInstance()->addCss(TMPL_URL . '/css/ny.css?v='.(int)@filemtime($_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/css/ny.css'));
	if (pksMob()) Asset::getInstance()->addCss(TMPL_URL . '/mob/mob.css?v='.(int)@filemtime(__DIR__ . '/mob/mob.css'));
	
	Asset::getInstance()->addJs(TMPL_URL . '/libs/jquery/jquery-3.6.0.min.js');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <title><?$APPLICATION->ShowTitle()?></title>
	<link rel="shortcut icon" type="image/png" href="<?=SITE_DIR?>favicon.png" />
	
	<? $APPLICATION->ShowHead(); ?>
	
	<?php if ($curPage == SITE_DIR . 'index.php'): ?>
	<style id="pks-hide-sales">section.catalog,section.sale{display:none}</style>
	<?php endif; ?>
	<?php if (strpos($curPage, '/legal-entities/') !== false): ?>
	<style id="pks-hide-thresholds">.numbers--conditions .numbers__item:nth-child(1),.numbers--conditions .numbers__item:nth-child(4){display:none}</style>
	<?php endif; ?>
	<script>
		var template = {
			'url_theme' : '<?=TMPL_URL?>',
		}
	</script>
<style>
	.grecaptcha-badge {
		z-index: 99999 !important;
		right: auto !important;
		left: 0 !important;
		bottom: 14px !important;
		width: 70px !important;
		overflow: hidden !important;
		box-shadow: none !important;
	}
	.grecaptcha-badge:hover {
		width: 256px !important;
	}
</style>
<script src="https://www.google.com/recaptcha/api.js?render=6LcTkPstAAAAAJqyBpJS-ijT0aQRuE9fucfrEciT" async></script>
<?/* JivoSite отключён 30.11.2026, заменён на чат Б24
<script src="//code.jivo.ru/widget/UYAEtt3MBz" async></script>
*/?>
<script>
	(function(w,d,u){
		var s=d.createElement('script');s.async=true;s.src=u+'?'+(Date.now()/60000|0);
		var h=d.getElementsByTagName('script')[0];h.parentNode.insertBefore(s,h);
	})(window,document,'https://cdn-ru.bitrix24.ru/b34060156/crm/site_button/loader_2_08f3mq.js');
</script>
</head>
<body<?=pksMob() ? ' class="pks-m' . ($curPage === '/personal/cart/index.php' ? ' pks-m-cart' : ($curPage === '/personal/order/make/index.php' && !isset($_GET['ORDER_ID']) ? ' pks-m-order' : '')) . '"' : ''?>>
	<div id="panel"><? $APPLICATION->ShowPanel(); ?></div>
	<div class="wrapper <?= (strpos($curPage, '/catalog/') !== false ? 'wrapper_catalog ' : '') . ($curPage != SITE_DIR . 'index.php' ? 'wrapper_page' : '') ?>"> 
		<header class="header default">
			<div class="container">
				<div class="header__top">
					<? $CurrentCity = getCurrentCityInfo(); ?>
					<div class="header__location">
						<div class="location-main__value"><?=$CurrentCity['NAME']?></div>
						<div class="dropdown-city"> 
							<div class="close-dropdown"><i class="far fa-times"></i></div>
							<div class="dropdown-city__title">Ваш город — <span><?=$CurrentCity['NAME']?>?</span></div> 
							<div class="dropdown-city__buttons">
								<span class="btn-main close-city">Все верно</span> 
								<span class="btn-main btn-main--page">Сменить город</span> 
							</div>
						</div>
						<div class="modal-city"> 
							<div class="modal-city__wrappper">
								<div class="modal-city__content js-list-cities">
									<div class="close-dropdown"><i class="far fa-times"></i></div>
									<div class="modal-city__search">
										<div>
											<input class="js-b-cityselect" type="text" placeholder="Введите название города" required>
											<div class="b-cityselect-drop js-b-cityselect-drop"></div>
										</div>
									</div>
									<ul class="list-cities">
									<?
										$cities_list = getCities();
										foreach($cities_list as $elem){
									?>
										<li><a <?=(getCurrentCity() == $elem['CODE'] ? 'class="active"' : '')?> rel="<?=$elem['CODE']?>" href="<?=$elem['PROPERTY_LINK_VALUE']?>"><?=$elem['NAME']?></a></li>
									<? } ?>
									</ul> 
								</div>
							</div>
						</div>
					</div>
					<?$APPLICATION->IncludeComponent("bitrix:menu", "header", ["ALLOW_MULTI_SELECT" => "N", "DELAY" => "N", "MAX_LEVEL" => "1", "MENU_THEME" => "site", "ROOT_MENU_TYPE" => "top", "USE_EXT" => "N"]);?>
					<ul class="list-socials">
						<li><a target="_blank" href="<?=\COption::GetOptionString("askaron.settings", "UF_TG")?>"><img src="<?=TMPL_URL?>/img/tg.svg" alt="Telegram"></a></li>
						<li><a target="_blank" href="<?=\COption::GetOptionString("askaron.settings", "UF_MAX")?>"><img src="<?=TMPL_URL?>/img/max.svg" alt="MAX"></a></li>
					</ul>
					<div class="phone-main">
						<a href="tel:"><?=\COption::GetOptionString("askaron.settings", "UF_PHONE_1")?></a>
						<a href="tel:"><?=\COption::GetOptionString("askaron.settings", "UF_PHONE_2")?></a>
					</div>
				</div>
				<div class="header__middle">
					<div class="sandwich">
						<div class="sw-topper"></div>
						<div class="sw-bottom"></div>
						<div class="sw-footer"></div>
					</div>
					<a href="/" class="logo">
						<img src="<?=TMPL_URL?>/img/logo.svg" alt="ПКС Маркет">
					</a>
					<div class="header__buttons">
						<a href="/catalog/" class="btn-main btn-main--catalog"><img src="<?=TMPL_URL?>/img/menu.svg" alt="">Каталог</a>
						<a href="/legal-entities/" class="btn-main btn-main--page"><img src="<?=TMPL_URL?>/img/market.svg" alt="">Юр. лицам</a>
					</div>
					<div class="search-main">
					<?$APPLICATION->IncludeComponent(
						"bitrix:search.title",
						"bootstrap_v4", Array(
							"SHOW_INPUT" => "Y",
							"INPUT_ID" => "title-search-input-1",
							"CONTAINER_ID" => "title-search-1",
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
							"TOP_COUNT" => "20",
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
							"SHOW_NUM_PRODUCTS" => "Y",
							"SHOW_PERSONAL_LINK" => "N",
							"SHOW_REGISTRATION" => "N",
							"SHOW_TOTAL_PRICE" => "Y",
							"SHOW_PRODUCTS" => "N",
						),
						false,
						array('HIDE_ICONS' => 'Y')
					);?>
					<div class="phone-mobile">
						<button type="button" class="phone-mobile__toggle" aria-label="Позвонить"><i class="fas fa-phone-alt"></i></button>
						<div class="phone-mobile__list">
							<a href="tel:"><?=\COption::GetOptionString("askaron.settings", "UF_PHONE_1")?></a>
							<a href="tel:"><?=\COption::GetOptionString("askaron.settings", "UF_PHONE_2")?></a>
						</div>
					</div>
				</div>
				<div class="header__bottom">
					<div class="show-mobile">
						<div class="search-main">
							<?$APPLICATION->IncludeComponent(
								"bitrix:search.title",
								"bootstrap_v4", Array(
									"SHOW_INPUT" => "Y",
									"INPUT_ID" => "title-search-input-2",
									"CONTAINER_ID" => "title-search-2",
									"PRICE_CODE" => array("BASE"),
									"PRICE_VAT_INCLUDE" => "Y",
									"PREVIEW_TRUNCATE_LEN" => "150",
									"SHOW_PREVIEW" => "Y",
									"PREVIEW_WIDTH" => "80",
									"PREVIEW_HEIGHT" => "80",
									"CONVERT_CURRENCY" => "Y",
									"CURRENCY_ID" => "RUB",
									"PAGE" => "#SITE_DIR#catalog/",
									"NUM_CATEGORIES" => "2",
									"TOP_COUNT" => "20",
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
						<? $CurrentCity = getCurrentCityInfo(); ?>
						<div class="header__location">
							<div class="location-main__value js-mob-location"><?=$CurrentCity['NAME']?></div>
							<div class="dropdown-city">
								<div class="close-dropdown"><i class="far fa-times"></i></div>
								<div class="dropdown-city__title">Ваш город — <span><?=$CurrentCity['NAME']?>?</span></div>
								<div class="dropdown-city__buttons">
									<span class="btn-main close-city">Все верно</span>
									<span class="btn-main btn-main--page">Сменить город</span>
								</div>
							</div>
							<div class="modal-city">
								<div class="modal-city__wrappper">
									<div class="modal-city__content js-list-cities">
									<div class="close-dropdown"><i class="far fa-times"></i></div>
									<div class="modal-city__search">
										<div>
											<input class="js-b-cityselect" type="text" placeholder="Введите название города" required>
											<div class="b-cityselect-drop js-b-cityselect-drop"></div>
										</div>
									</div>
										<ul class="list-cities">
										<?
											$cities_list = getCities();
											foreach($cities_list as $elem){
										?>
											<li><a <?=(getCurrentCity() == $elem['CODE'] ? 'class="active"' : '')?> rel="<?=$elem['CODE']?>" href="<?=$elem['PROPERTY_LINK_VALUE']?>"><?=$elem['NAME']?></a></li>
										<? } ?>
										</ul> 
									</div>
								</div>
							</div>
						</div>
						<div class="header__buttons">
							<a href="/catalog/" class="btn-main btn-main--catalog"><img src="<?=TMPL_URL?>/img/menu.svg" alt="">Каталог</a>
							<a href="/legal-entities/" class="btn-main btn-main--page"><img src="<?=TMPL_URL?>/img/market.svg" alt="">Юр. лицам</a>
						</div>
					</div>
					<nav class="nav">
						<?$APPLICATION->IncludeComponent("bitrix:main.include", "", ["AREA_FILE_SHOW" => "file", "PATH" => SITE_DIR."include/header-catalog-menu.php"], false, ['HIDE_ICONS' => 'Y']);?>
					</nav>
					<div class="show-mobile">
						<?$APPLICATION->IncludeComponent("bitrix:menu", "header", ["ALLOW_MULTI_SELECT" => "N", "DELAY" => "N", "MAX_LEVEL" => "1", "MENU_THEME" => "site", "ROOT_MENU_TYPE" => "top", "USE_EXT" => "N"]);?>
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
								"SHOW_NUM_PRODUCTS" => "Y",
								"SHOW_PERSONAL_LINK" => "N",
								"SHOW_REGISTRATION" => "N",
								"SHOW_TOTAL_PRICE" => "Y",
								"SHOW_PRODUCTS" => "N",
							),
							false,
							array('HIDE_ICONS' => 'Y')
						);?>
					</div>
				</div>
			</div>
			<div class="menu-overlay"></div>
		</header>
<?php if (pksMob() && $curPage === '/personal/cart/index.php') include __DIR__ . '/mob/cart-page.php'; ?>
		<?=($curPage_temp[1] == 'personal' || $curPage_temp[1] == 'login' || $curPage_temp[1] == 'auth' ? '<section class="page-authorization"><div class="container">' : '')?>

<?php
	if ($curPage == SITE_DIR . 'index.php') {
		$GLOBALS['PKS_HIDE_SALES'] = true;
	}
?>
