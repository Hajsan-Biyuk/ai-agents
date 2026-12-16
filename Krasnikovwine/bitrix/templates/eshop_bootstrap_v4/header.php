<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();
include $_SERVER["DOCUMENT_ROOT"]."/include/main/bakaleya_urlrewrite.php";
IncludeTemplateLangFile($_SERVER["DOCUMENT_ROOT"]."/bitrix/templates/".SITE_TEMPLATE_ID."/header.php");
$APPLICATION->SetTitle("");
CJSCore::Init(array("fx"));
$curPage = $APPLICATION->GetCurPage(true);

$temp = explode('/', $curPage);
if($temp[1] == 'personal') \Bitrix\Main\UI\Extension::load("ui.bootstrap4");


if (isset($_GET["theme"]) && in_array($_GET["theme"], array("blue", "green", "yellow", "red"))){
	COption::SetOptionString("main", "wizard_eshop_bootstrap_theme_id", $_GET["theme"], false, SITE_ID);
}
$theme = COption::GetOptionString("main", "wizard_eshop_bootstrap_theme_id", "green", SITE_ID);



	use Bitrix\Main\Page\Asset;
	
	
	Asset::getInstance()->addString('<meta charset="UTF-8"/>');
	Asset::getInstance()->addString('<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1"/>');
	Asset::getInstance()->addString('<meta name="format-detection" content="telephone=no"/>');
	Asset::getInstance()->addString('<meta http-equiv="X-UA-Compatible" content="IE=edge"/>');
	//Asset::getInstance()->addString('<meta name="theme-color" content="#263238">');
	Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . '/libs/bootstrap/bootstrap-grid.css');
	Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . '/libs/fontawesome-free-5.12.0-web/css/all.min.css');
	Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . '/libs/fancybox/jquery.fancybox.css');
	Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . '/libs/ion.rangeSlider-master/css/ion.rangeSlider.min.css');
	Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . '/libs/ion.rangeSlider-master/css/ion.rangeSlider.min.css');
	Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . '/libs/slick-1.5.9/slick/slick.css');
	Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . '/libs/slick-1.5.9/slick/slick-theme.css');
	Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . '/css/fonts.css');
	Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . '/css/main.css?ver=1.5');
	Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . '/css/media.css?ver=1.5');
	Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . '/css/add_style.css?v='.filemtime($_SERVER['DOCUMENT_ROOT'].SITE_TEMPLATE_PATH.'/css/add_style.css')); // time() не давал кешировать
	
	Asset::getInstance()->addJs(SITE_TEMPLATE_PATH . '/libs/jquery/jquery-1.11.1.min.js');
	Asset::getInstance()->addJs(SITE_TEMPLATE_PATH . '/libs/jquery-mousewheel/jquery.mousewheel.min.js');
	Asset::getInstance()->addJs(SITE_TEMPLATE_PATH . '/libs/fancybox/jquery.fancybox.pack.js');
	Asset::getInstance()->addJs(SITE_TEMPLATE_PATH . '/libs/slick-1.5.9/slick/slick.min.js');
	Asset::getInstance()->addJs(SITE_TEMPLATE_PATH . '/libs/scroll2id/PageScroll2id.min.js');
	Asset::getInstance()->addJs(SITE_TEMPLATE_PATH . '/libs/ion.rangeSlider-master/js/ion.rangeSlider.min.js');
	Asset::getInstance()->addJs(SITE_TEMPLATE_PATH . '/libs/mask/jquery.maskedinput.js');
	Asset::getInstance()->addJs(SITE_TEMPLATE_PATH . '/libs/jQueryFormStyler-master/jquery.formstyler.min.js');
	Asset::getInstance()->addJs(SITE_TEMPLATE_PATH . '/js/jquery.cookie.js');

?><!DOCTYPE html>
<html xml:lang="<?=LANGUAGE_ID?>" lang="<?=LANGUAGE_ID?>">
<head>
    <title><?$APPLICATION->ShowTitle()?></title>
	<link rel="shortcut icon" type="image/png" href="/favicon.png" />
	<meta name="yandex-verification" content="8f94a91be1c4413a" />
	<meta name="google-site-verification" content="EMyBan7-vVy-7UE_7GHTthjQc_VlbphWr6CCwEKtVR8" />
	<meta name="yandex-verification" content="cc55a6fd8347dd57" />
	<?php
	// canonical: на карточках товара его уже выводит компонент каталога (на основной адрес карточки),
	// поэтому второй тег отсюда конфликтовал с ним. Здесь он остаётся только для остальных страниц.
	if (!function_exists('krasnikovCanonicalTag')) {
		function krasnikovCanonicalTag()
		{
			if (!empty($GLOBALS['KRASNIKOV_COMPONENT_CANONICAL'])) {
				return '';
			}
			global $APPLICATION;
			$krasnikovCanon = $APPLICATION->GetCurPage(false);
			if ($krasnikovCanon === "/index.php" || $krasnikovCanon === "") {
				$krasnikovCanon = "/";
			}
			return '<link rel="canonical" href="https://krasnikovwine.ru' . htmlspecialchars($krasnikovCanon, ENT_QUOTES | ENT_HTML5) . '" />';
		}
	}
	$APPLICATION->AddBufferContent('krasnikovCanonicalTag');
	?>
	<? $APPLICATION->ShowHead(); ?>
	
	<script>
		var template = {
			'url_theme' : '<?=SITE_TEMPLATE_PATH?>',
		}
	</script>

	<!-- Yandex.Metrika counter -->
		<script type="text/javascript" >
		(function(m,e,t,r,i,k,a){m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};
		m[i].l=1*new Date();k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)})
		(window, document, "script", "https://mc.yandex.ru/metrika/tag.js", "ym");

		ym(79002949, "init", {
		clickmap:true,
		trackLinks:true,
		accurateTrackBounce:true,
		webvisor:true
		});
		</script>
		<noscript><div><img src="https://mc.yandex.ru/watch/79002949" style="position:absolute; left:-9999px;"  /></div></noscript>
	<!-- /Yandex.Metrika counter -->

</head>
<body class="<?=$APPLICATION->ShowProperty("fv-body-class")?>">
	<?php
		ob_start();
		$APPLICATION->IncludeComponent(
			"bitrix:main.include",
			"",
			array(
				"AREA_FILE_SHOW" => "file",
				"PATH" => SITE_DIR."include/main/head_phone.php"
			),
			false,
			array('HIDE_ICONS' => 'Y')
		);
		$company_phone = ob_get_contents();
		ob_end_clean();
	?>
	<div id="panel"><? $APPLICATION->ShowPanel(); ?></div>
	<div class="wrapper"> 
		<?$APPLICATION->IncludeComponent(
			"bitrix:sale.basket.basket.line",
			"fv_fixed_linkse",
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
		<header class="header header_newyear"> 
			<div class="container">
				<?$APPLICATION->IncludeComponent(
					"bitrix:main.include",
					"",
					array(
						"AREA_FILE_SHOW" => "file",
						"PATH" => SITE_DIR."include/main/head_menu_top.php"
					),
					false,
					array('HIDE_ICONS' => 'Y')
				);?>
			</div>
			<div class="container">
				<div class="header__top">
					<div class="header__left">
						<span class="btn_nav btn_nav_catalog">
							<span class='sandwich'>
								<span class='sw-topper'></span>
								<span class='sw-bottom'></span>
								<span class='sw-footer'></span>
							</span>
						</span>
						<span class="btn_nav btn_nav_menu">
							<span class='sandwich'>
								<span class='sw-topper'></span>
								<span class='sw-bottom'></span>
								<span class='sw-footer'></span>
							</span>
						</span>
						<a href="/" class="logo">
							<img src="<?=SITE_TEMPLATE_PATH?>/img/logo.png" alt="магазин элитного алкоголя Красников Вайн в Симферополе">
						</a>
						<div class="desc-logo">
						<?php
							$APPLICATION->IncludeComponent(
								"bitrix:main.include",
								"",
								array(
									"AREA_FILE_SHOW" => "file",
									"PATH" => SITE_DIR."include/main/head_desc.php"
								)
							);
						?>
						</div>
						<a href="tel:<?=preg_replace('/[^0-9]/', '', $company_phone)?>" class="btn-phone"><i class="fas fa-phone"></i></a>
						<?$APPLICATION->IncludeComponent(
							"bitrix:sale.basket.basket.line",
							"fv_basket_mobile",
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
					<div class="form-search">
					<?$APPLICATION->IncludeComponent("bitrix:search.title","bootstrap_v4",Array(
							"SHOW_INPUT" => "Y",
							"INPUT_ID" => "title-search-input",
							"CONTAINER_ID" => "title-search",
							"PRICE_CODE" => array("Розничная цена"),
							"PRICE_VAT_INCLUDE" => "Y",
							"PREVIEW_TRUNCATE_LEN" => "150",
							"SHOW_PREVIEW" => "Y",
							"PREVIEW_WIDTH" => "80",
							"PREVIEW_HEIGHT" => "80",
							"CONVERT_CURRENCY" => "Y",
							"CURRENCY_ID" => "RUB",
							"PAGE" => "#SITE_DIR#search/index.php",
							"NUM_CATEGORIES" => "1",
							"TOP_COUNT" => "20",
							"ORDER" => "date",
							"USE_LANGUAGE_GUESS" => "Y",
							"CHECK_DATES" => "Y",
							"SHOW_OTHERS" => "Y",
							"CATEGORY_0" => array("iblock_1c_catalog"),
							"CATEGORY_0_iblock_1c_catalog" => array("all"),
							"CATEGORY_0_TITLE" => "Каталог",
						)
					);?>
					</div>
					<div class="location-block">
						<div class="location-value">
							<?php
								$APPLICATION->IncludeComponent(
									"bitrix:main.include",
									"",
									array(
										"AREA_FILE_SHOW" => "file",
										"PATH" => SITE_DIR."include/main/head_address.php"
									)
								);
							?>
							<i class="fas fa-chevron-down"></i>
						</div>
						<div class="location-block__list">
							<ul class="head_store_list">
							<?php
							$rsStore = \Bitrix\Catalog\StoreTable::getList(array(
								'filter' => array('ACTIVE' => 'Y', '!ID' => [5, 6, 7, 9]),
							));
							while($arStore = $rsStore->fetch()){
								echo '<li><a phone="'. $arStore['PHONE'] .'" work="'. $arStore['SCHEDULE'] .'" href="#">г. Симферополь, '. $arStore['TITLE'] .'<br> '. $arStore['ADDRESS'] .'</a></li>';
							}
							?>
							</ul>
						</div>
					</div>
					<div class="contacts-item js-contacts-item">
						<strong>
							<a href="tel:<?=preg_replace('/[^0-9]/', '', $company_phone)?>">
							<?php
								$APPLICATION->IncludeComponent(
									"bitrix:main.include",
									"",
									array(
										"AREA_FILE_SHOW" => "file",
										"PATH" => SITE_DIR."include/main/head_phone.php"
									)
								);
							?>
							</a>
						</strong>
						<p>
						<?php
							$APPLICATION->IncludeComponent(
								"bitrix:main.include",
								"",
								array(
									"AREA_FILE_SHOW" => "file",
									"PATH" => SITE_DIR."include/main/head_work.php"
								)
							);
						?>
						</p>
					</div>

				</div>
				<div class="menu-catalog">
					<div class="menu-catalog__close">Закрыть</div>
					<div class="menu-catalog__wrap">
					<?php
						$APPLICATION->IncludeComponent(
							"bitrix:main.include",
							"",
							array(
								"AREA_FILE_SHOW" => "file",
								"PATH" => SITE_DIR."include/main/menu_mobbile.php"
							),
							false,
							array('HIDE_ICONS' => 'Y')
						);
					?>
					</div>
				</div>
			</div>
			<div class="header__bottom default">
				<div class="container">
					<div class="btn-catalog-mobile"><i class="far fa-bars"></i> каталог</div>
					<ul class="menu">
					<?$APPLICATION->IncludeComponent(
						"bitrix:main.include",
						"",
						array(
							"AREA_FILE_SHOW" => "file",
							"PATH" => SITE_DIR."include/main/head_menu.php"
						),
						false,
						array('HIDE_ICONS' => 'Y')
					);?>
					</ul>
					
				</div>
			</div>
			<div class="menu-mobile">
				<div class="footer__list">
				<?$APPLICATION->IncludeComponent(
					"bitrix:main.include",
					"",
					array(
						"AREA_FILE_SHOW" => "file",
						"PATH" => SITE_DIR."include/main/footer_menu.php"
					),
					false
				);?>
				</div>
				<ul class="fixed-links">
					<li><a rel="nofollow" target="_blank" href="https://t.me/krasnikov_admin" class="fixed-links__telegram"><i class="fab fa-telegram"></i></a></li>
					<li><a rel="nofollow" target="_blank" href="https://max.ru/u/f9LHodD0cOJCIhrZ9vrY9wYxe2yHJRVNQ7vr-P4n6hJI9KdlFb4rYTwApr4" class="fixed-links__max"><img src="<?=SITE_TEMPLATE_PATH?>/img/max.svg" alt=""></a></li>
					<? /* <li><a rel="nofollow" target="_blank" href="https://wtsp.cc/79782729248" class="fixed-links__whatsapp"><i class="fab fa-whatsapp"></i></a></li> */ ?>
					<? /* ?><li><a rel="nofollow" target="_blank" href="viber://chat?number=<?=preg_replace('/[^0-9]/', '', $company_phone)?>" class="fixed-links__viber"><i class="fab fa-viber"></i></a></li><? */ ?>
				</ul>
				<? /* ?>
				<div class="location-block">
					<div class="location-value">
						<?php
							$APPLICATION->IncludeComponent(
								"bitrix:main.include",
								"",
								array(
									"AREA_FILE_SHOW" => "file",
									"PATH" => SITE_DIR."include/main/head_address.php"
								)
							);
						?>
						<i class="fas fa-chevron-down"></i>
					</div>
				</div>
				<div class="contacts-item">
					<strong>
						<a href="tel:<?=preg_replace('/[^0-9]/', '', $company_phone)?>">
						<?php
							$APPLICATION->IncludeComponent(
								"bitrix:main.include",
								"",
								array(
									"AREA_FILE_SHOW" => "file",
									"PATH" => SITE_DIR."include/main/head_phone.php"
								)
							);
						?>
						</a>
					</strong>
					<p>
					<?php
						$APPLICATION->IncludeComponent(
							"bitrix:main.include",
							"",
							array(
								"AREA_FILE_SHOW" => "file",
								"PATH" => SITE_DIR."include/main/head_work.php"
							)
						);
					?>
					</p>
				</div>
				<? */ ?>
				<div class="location-block__list">
					<ul class="head_store_list">
					<?php
					$rsStore = \Bitrix\Catalog\StoreTable::getList(array(
						'filter' => array('ACTIVE' => 'Y', '!ID' => [5, 6, 7, 9]),
					));
					while($arStore = $rsStore->fetch()){
						echo '<li> <div phone="'. $arStore['PHONE'] .'" work="'. $arStore['SCHEDULE'] .'">г. Симферополь, '. $arStore['TITLE'] .'<br> '. $arStore['ADDRESS'] .'</div> <a href="tel:'.$arStore['PHONE']. '">'.$arStore['PHONE']. '</a><div>'. $arStore['SCHEDULE'] .'</div></li>';
					}
					?>
					</ul>
				</div>
			</div>
			<div class="form-search form-search_mobile">
				<form action="/search/">
					<input type="text" placeholder="Поиск по сайту" required="required" name="q" value="<?=$_REQUEST['q']?>" />
					<button class="btn-search"><i class="far fa-search"></i></button>
				</form>
			</div>
		</header>
<?php if (in_array($APPLICATION->GetCurPage(false), array("/", "/index.php"), true)) include $_SERVER["DOCUMENT_ROOT"].SITE_DIR."include/main/home_headings.php"; ?>