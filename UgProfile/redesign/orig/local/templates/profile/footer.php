<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();?> <?
	$curPage = $APPLICATION->GetCurPage(true);
	$curPage_temp = explode('/', $curPage);
?> <?=($curPage_temp[1] == 'personal' ? '</div></section>' : '')?> <?if ($curPage == SITE_DIR.'index.php'):?><?$APPLICATION->IncludeFile(SITE_DIR."include/home-help.php", [], ["MODE" => "php"]);?><?endif;?> <footer class="footer">
<div class="container">
	<div class="row">
		<div class="col-lg-2">
			<div class="footer__logo">
 <a href="/" class="logo"> <img alt="alt" src="<?=TMPL_URL?>/img/logo.svg"> </a>
				<div class="logo-descr">
					<?=\COption::GetOptionString("askaron.settings", "UF_LOGO_DESC")?>
				</div>
			</div>
		</div>
		<div class="col-lg-2 col-6">
			<div class="footer__title">
				Главное
			</div>
			 <?$APPLICATION->IncludeFile(SITE_DIR."include/footer-menu-main.php", [], ["MODE" => "php"]);?>
		</div>
		<div class="col-lg-2 col-6">
			<div class="footer__title">
				Каталог продукции
			</div>
			 <?$APPLICATION->IncludeComponent(
	"bitrix:main.include",
	"",
	Array(
		"AREA_FILE_SHOW" => "file",
		"PATH" => SITE_DIR."include/footer-menu-catalog.php"
	),
false,
Array(
	'HIDE_ICONS' => 'Y'
)
);?>
		</div>
		<div class="col-lg-3 col-6">
			<div class="footer__column">
				<div class="footer__title">
					Наш офис
				</div>
				<p>
					<?=\COption::GetOptionString( "askaron.settings", "UF_OFFICE_ADDRESS")?>
				</p>
				<p>
					<?=\COption::GetOptionString( "askaron.settings", "UF_OFFICE_PHONE_2")?>
				</p>
				<p>
					<?=\COption::GetOptionString( "askaron.settings", "UF_OFFICE_ADDRESS_2")?>
				</p>
				<p>
					<?=\COption::GetOptionString( "askaron.settings", "UF_PHONE_FOOTER")?>
				</p>
				<ul class="list-socials">
    <li>
        <a href="<?=htmlspecialcharsbx(\COption::GetOptionString(
            "askaron.settings",
            "UF_SOCIAL_TG"
        ))?>"
           target="_blank"
           rel="noopener noreferrer">
            <img
                src="<?=TMPL_URL?>/img/tg.svg"
                alt="Telegram"
            >
        </a>
    </li>

    <li>
        <a href="<?=htmlspecialcharsbx(\COption::GetOptionString(
            "askaron.settings",
            "UF_SOCIAL_WP"
        ))?>"
           target="_blank"
           rel="noopener noreferrer">
            <img
                src="<?=TMPL_URL?>/img/wp.svg"
                alt="WhatsApp"
            >
        </a>
    </li>
</ul>
				<div class="footer__title">
					Режим работы
				</div>
				 <?=\COption::GetOptionString( "askaron.settings", "UF_WORK")?>
			</div>
		</div>
		<div class="col-lg-3 col-6">
			<div class="footer__column">
				<div class="footer__title">
					Наши заводы
				</div>
				 <?$APPLICATION->IncludeFile(SITE_DIR."include/footer-our-factories.php", [], ["MODE" => "php"]);?><br>
				<div class="footer__title">
					Реквизиты
				</div>
				<p>
					 ООО «Юг-Профиль»<br>
					 344012, г. Ростов-на-Дону<br>
					 пр. Будённовский, 101 Б/1<br>
					 ИНН: 6165100022<br>
					 КПП: 616501001<br>
					 ОГРН: 1026103729937
				</p>
			</div>
		</div>
	</div>
</div>
<div class="footer-bottom">
	<div class="container">
		<div class="row align-items-center">
			<div class="col-lg-2">
 <a href="/privacy-policy/">Политика конфиденциальности</a>
			</div>
			<div class="col-lg-3">
 <a href="/soglasie/">Согласие на обработку персональных данных</a>
			</div>
			<div class="col-lg-2">
				<div class="copyright">
					© Copyright <?=date('Y')?> г.
				</div>
			</div>
			<div class="col-lg">
				<div class="create">
					Сделано в <a target="_blank" href="https://sheer.ru"><img alt="alt" src="<?=TMPL_URL?>/img/copy.svg"></a>
				</div>
			</div>
			<div class="col-lg-4">
			</div>
		</div>
	</div>
</div>
 </footer>
<div id="modal-callback" class="modal-block">
	<div class="form-page">
		 <?$APPLICATION->IncludeComponent(
	"bitrix:main.include",
	"",
	Array(
		"AREA_FILE_SHOW" => "file",
		"PATH" => SITE_DIR."include/forms/modal-callback.php"
	),
false,
Array(
	'HIDE_ICONS' => 'Y'
)
);?>
	</div>
</div>
<div id="modal-dealer" class="modal-block">
	<div class="form-page">
		 <?$APPLICATION->IncludeComponent(
	"bitrix:main.include",
	"",
	Array(
		"AREA_FILE_SHOW" => "file",
		"PATH" => SITE_DIR."include/forms/modal-dealer.php"
	),
false,
Array(
	'HIDE_ICONS' => 'Y'
)
);?>
	</div>
</div>
<div id="modal-b-click" class="modal-block">
	<div class="form-page">
		 <?$APPLICATION->IncludeComponent(
	"bitrix:main.include",
	"",
	Array(
		"AREA_FILE_SHOW" => "file",
		"PATH" => SITE_DIR."include/forms/b-click.php"
	),
false,
Array(
	'HIDE_ICONS' => 'Y'
)
);?>
	</div>
</div>
<?php
	use Bitrix\Main\Page\Asset;
	
	Asset::getInstance()->addJs(TMPL_URL . '/libs/fancybox-master/dist/jquery.fancybox.min.js');
	Asset::getInstance()->addJs(TMPL_URL . '/libs/slick-1.5.9/slick/slick.min.js');
	Asset::getInstance()->addJs(TMPL_URL . '/libs/mask/jquery.maskedinput.js');
	Asset::getInstance()->addJs(TMPL_URL . '/libs/jQueryFormStyler-master/jquery.formstyler.min.js');
	Asset::getInstance()->addJs('https://api-maps.yandex.ru/2.0/?load=package.full&lang=ru_RU');
	
	Asset::getInstance()->addJs(TMPL_URL . '/js/jquery.cookie.js');
	Asset::getInstance()->addJs(TMPL_URL . '/js/common.js?v='.time());
	Asset::getInstance()->addJs(TMPL_URL . '/js/calc.js?v='.time());
	Asset::getInstance()->addJs(TMPL_URL . '/js/app.js?v='.time());
?>
<!-- Yandex.Metrika counter -->
<script type="text/javascript" >
   (function(m,e,t,r,i,k,a){m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};
   m[i].l=1*new Date();
   for (var j = 0; j < document.scripts.length; j++) {if (document.scripts[j].src === r) { return; }}
   k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)})
   (window, document, "script", "https://mc.yandex.ru/metrika/tag.js", "ym");

   ym(94906657, "init", {
        clickmap:true,
        trackLinks:true,
        accurateTrackBounce:true,
        webvisor:true
   });
</script>
<!-- /Yandex.Metrika counter -->
<?if ($APPLICATION->GetCurPage(false) === SITE_DIR):?>
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Organization",
  "name": "Юг Профиль",
  "alternateName": "Производитель металлопрофиля в Ростове-на-Дону",
  "url": "https://ug-profile.ru/",
  "logo": "https://ug-profile.ru/local/templates/profile/img/logo.svg",
  "sameAs": [
    "<?=\COption::GetOptionString('askaron.settings', 'UF_SOCIAL_TG')?>",
    "<?=\COption::GetOptionString('askaron.settings', 'UF_SOCIAL_WP')?>"
  ],
  "contactPoint": {
    "@type": "ContactPoint",
    "telephone": "+7-863-232-63-26",
    "contactType": "customer service",
    "areaServed": "RU",
    "availableLanguage": ["Russian"]
  },
  "address": {
    "@type": "PostalAddress",
    "streetAddress": "пр. Буденновский, 101Б",
    "addressLocality": "Ростов-на-Дону",
    "postalCode": "344012",
    "addressCountry": "RU"
  },
  "foundingDate": "2002",
  "description": "Производство и продажа металлопрофиля, профнастила, труб и сэндвич-панелей в Ростове-на-Дону. 20 лет опыта, доставка по ЮФО и России, онлайн-расчёт кровли."
}
</script>
<?endif;?>
<?php
$schemaJsonLdFile = $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/schema-jsonld.php';
if (is_file($schemaJsonLdFile)) {
	include $schemaJsonLdFile;
}
?>