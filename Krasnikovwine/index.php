<?
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");
$APPLICATION->SetPageProperty("description", "Магазин вина и элитного алкоголя Krasnikov в Симферополе. В наличии есть вина, ром, водка, коньяк, шампанское и другие напитки, а также табак.");
$APPLICATION->SetTitle("Krasnikov Wine - Сеть винных магазинов в Крыму");
?><?
	include $_SERVER["DOCUMENT_ROOT"]."/catalog/_catalog_param.php";
	global $arrFilter;
	$arrFilter['SECTION_CODE'] = array('aktsii_mesyatsa');
	$_catalog_param = array_merge($_catalog_param, array("FILTER_NAME" => "arrFilter", "SET_TITLE" => "N", "HIDE_NOT_AVAILABLE" => "Y", "ELEMENT_SORT_FIELD" => "RAND", "CACHE_TIME" => 3600)); // RAND: подборки меняются раз в час

?>
<div class="container">
	 &nbsp;
	<h1 class="title-section">Сеть винных магазинов в Крыму</h1>
</div>
<div class="billbord">
	<div class="container">
		<div class="row">
			<div class="col-lg-8">
				 <?$APPLICATION->IncludeComponent(
	"bitrix:news.list",
	"fv_main_slider",
	Array(
		"KW_DEVICE" => (new \Bitrix\Conversion\Internals\MobileDetect)->isMobile() ? "mobile" : "desktop", // шаблон берёт картинку по устройству — свой кеш на тип
		"IBLOCK_ID" => "5",
		"IBLOCK_TYPE" => "news",
		"NEWS_COUNT" => "20",
		"PROPERTY_CODE" => array("LINK", "BTN_TEXT"),
		"SET_BROWSER_TITLE" => "N",
		"SET_TITLE" => "N",
		"SORT_BY1" => "SORT",
		"SORT_ORDER1" => "ASC"
	),
$component
);?>
			</div>
			<div class="col-lg-4 billbord__right">
				<div class="banner banner_1">
					 <?$APPLICATION->IncludeComponent(
	"bitrix:main.include",
	"",
	Array(
		"AREA_FILE_SHOW" => "file",
		"PATH" => SITE_DIR."include/main/banner_1.php"
	),
Array(
	'ACTIVE_COMPONENT' => 'N'
)
);?>
				</div>
				<div class="banner banner_2">
					 <?$APPLICATION->IncludeComponent(
	"bitrix:main.include",
	"",
	Array(
		"AREA_FILE_SHOW" => "file",
		"PATH" => SITE_DIR."include/main/banner_2.php"
	)
);?>
				</div>
			</div>
		</div>
	</div>
</div>
<div class="products">
	<div class="container">
		<div class="tabs">
			<div class="tabs__item">
 <a href="#tab1">Акции месяца</a>
			</div>
			<div class="tabs__item">
 <a href="#tab2">Местные вина</a>
			</div>
			<div class="tabs__item active">
 <a href="#tab3">Европейские вина</a>
			</div>
			<div class="tabs__item">
 <a href="#tab4">Крепкие напитки</a>
			</div>
			<div class="tabs__item">
 <a href="#tab5">Бестселлеры</a>
			</div>
			<div class="tabs__circle">
			</div>
		</div>
		<div class="tab-container">
			<div class="tab-pane" id="tab1">
				 <?
				$arrFilter['SECTION_CODE'] = array('aktsii_mesyatsa');
				$APPLICATION->IncludeComponent(
					"bitrix:catalog.section",
					"fv_sliders",
					$_catalog_param,
					$component
				);
			?>
			</div>
			<div class="tab-pane" id="tab2">
				 <?
				$arrFilter['SECTION_CODE'] = array('mestnye_vina');
				$APPLICATION->IncludeComponent(
					"bitrix:catalog.section",
					"fv_sliders",
					$_catalog_param,
					$component
				);
			?>
			</div>
			<div class="tab-pane active" id="tab3">
				 <?
				$arrFilter['SECTION_CODE'] = array('evropeyskie_vina');
				$APPLICATION->IncludeComponent(
					"bitrix:catalog.section",
					"fv_sliders",
					$_catalog_param,
					$component
				);
			?>
			</div>
			<div class="tab-pane" id="tab4">
				 <?
				$arrFilter['SECTION_CODE'] = array('krepkie_napitki_slayder');
				$APPLICATION->IncludeComponent(
					"bitrix:catalog.section",
					"fv_sliders",
					$_catalog_param,
					$component
				);
			?>
			</div>
			<div class="tab-pane" id="tab5">
				 <?
				$arrFilter['SECTION_CODE'] = array('bestsellery');
				$APPLICATION->IncludeComponent(
					"bitrix:catalog.section",
					"fv_sliders",
					$_catalog_param,
					$component
				);
			?>
			</div>
		</div>
	</div>
</div>
<div class="expert">
	<div class="container">
		<div class="title-section">
			 Выбор эксперта-сомелье
		</div>
		 <?
			$arrFilter['SECTION_CODE'] = array('vybor_eksperta_somele');
			$APPLICATION->IncludeComponent(
				"bitrix:catalog.section",
				"fv_sliders",
				$_catalog_param,
				$component
			);
		?>
	</div>
</div>
<div class="showcase">
	<div class="container">
		<div class="title-section">
			 Интернет-витрина сети магазинов Krasnikov Wine
		</div>
		<div class="row row_showcase">
			 <?$APPLICATION->IncludeComponent(
	"bitrix:main.include",
	"",
	Array(
		"AREA_FILE_SHOW" => "file",
		"EDIT_TEMPLATE" => "",
		"PATH" => SITE_DIR."include/main/showcase.php"
	),
false,
Array(
	'HIDE_ICONS' => 'Y'
)
);?>
		</div>
	</div>
</div>
<div class="consultation">
	<div class="container">
		<div class="row">
			<div class="col-lg-6 offset-lg-2 col-md-6 consultation__left">
				<div class="title-big">
					 Есть сомнения <span>в выборе напитка?</span>
				</div>
				<div class="consultation__descr">
					 Получите <span>бесплатную консультацию</span> нашего сомелье
				</div>
				<div class="consultation__text">
					 В нашей команде есть 2 специалиста по вину - обучение проходили в школах Wine Lab и Энотрия
				</div>
			</div>
			<div class="col-lg-4 col-md-6">
				<div class="form-block fv-main-form">
					<form class="js-form">
 <input name="action" type="hidden" value="send-form"> <input name="form-name" type="hidden" value="consult"> <input name="form-title" type="hidden" value="Получить бесплатную консультацию сомелье">
						<div class="form-block__title">
							 Заполните форму и наш сомелье свяжется с Вами в течение часа
						</div>
						<div class="item-form">
 <input name="u-name" type="text" placeholder="Имя" required="required">
						</div>
						<div class="item-form">
 <input name="u-phone" type="text" placeholder="Телефон" class="input-phone" required="required">
						</div>
 <button class="btn-main" type="submit">Получить консультацию</button>
						<div class="checkbox">
							<label>
								<input type="checkbox" required="required"/>
								<span>Я даю <a href="/soglasie/">согласие на обработку моих персональных данных</a> ООО "Красников Вайн" в целях обработки заявки. <a href="/privacy/">Политика обработки персональных данных</a></span>
							</label>
						</div>
						<div class="checkbox">
							<label>
								<input type="checkbox"/>
								<span>Я согласен получать от ООО "Красников Вайн" информацию об акциях, дегустациях и новых поступлениях по телефону, в SMS и мессенджерах на указанный номер.</span>
							</label><br>
							<span>Вы можете отозвать своё согласие, написав на почту <a href="mailto:sale@krasnikovwine.ru">sale@krasnikovwine.ru</a></span>
						</div>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>
<div class="novelty">
	<div class="container">
		<div class="title-section">
			 Новинки весны 2026
		</div>
		 <?
		$arrFilter['SECTION_CODE'] = array('novinki');
			$APPLICATION->IncludeComponent(
				"bitrix:catalog.section",
				"fv_sliders",
				$_catalog_param,
				$component
			);
		?>
	</div>
</div>
<div class="news">
	<div class="container">
		<div class="title-section">
			 Новости и статьи
		</div>
		 <?$APPLICATION->IncludeComponent(
	"bitrix:news.list",
	"fv_main_news",
	Array(
		"IBLOCK_ID" => "1",
		"IBLOCK_TYPE" => "news",
		"NEWS_COUNT" => "3",
		"PROPERTY_CODE" => array("LINK"),
		"SET_BROWSER_TITLE" => "N",
		"SET_TITLE" => "N",
		"SORT_BY1" => "SORT",
		"SORT_ORDER1" => "ASC"
	),
$component
);?>
	</div>
</div>
 <br><?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");?>