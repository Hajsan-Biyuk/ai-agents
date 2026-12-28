<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();?>
<?php if (!empty($GLOBALS['PKS_HIDE_SALES'])): ?>
<script>
(function () {
	document.querySelectorAll('section.catalog').forEach(function (section) {
		var title = section.querySelector('h2.title-section');
		var text = title ? title.textContent.replace(/\s+/g, '') : '';
		if (text === 'Акции') {
			section.remove();
		}
	});
	document.querySelectorAll('section.sale').forEach(function (section) {
		section.remove();
	});
	document.querySelectorAll('a[href*="/sales"]').forEach(function (link) {
		link.remove();
	});
	var style = document.getElementById('pks-hide-sales');
	if (style) {
		style.remove();
	}
})();
</script>
<?php endif; ?>
<?php include $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/seo-head-meta.php'; ?>
<?
	$curPage = $APPLICATION->GetCurPage(true);
	$curPage_temp = explode('/', $curPage);
?>
	
	<?=($curPage_temp[1] == 'personal' || $curPage_temp[1] == 'login' || $curPage_temp[1] == 'auth'  ? '</div></section>' : '')?>
	<?php
		if ((defined('ERROR_404') && ERROR_404 == 'Y') || http_response_code() === 404) {
			include $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/page-404.php';
		}
	?>
	<footer class="footer">
		<div class="container">
			<div class="footer__grid">
				<div class="footer__column">
					<div class="footer__logo">
						<a href="/" class="logo">
							<img src="<?=TMPL_URL?>/img/logo2.svg" alt="ПКС Маркет">
						</a>
						<div class="logo-descr"><?=\COption::GetOptionString("askaron.settings", "UF_LOGO_DESCR")?></div>
					</div>
					<div class="footer__title">Реквизиты <i class="far fa-chevron-down"></i></div>
					<div class="footer__content">
						<?=\COption::GetOptionString("askaron.settings", "UF_REQUISITES")?>
					</div>
				</div>
				<div class="footer__column">
					<div class="footer__title">Каталог <i class="far fa-chevron-down"></i></div>
					<div class="footer__content">
						<?$APPLICATION->IncludeComponent("bitrix:main.include", "", ["AREA_FILE_SHOW" => "file", "PATH" => SITE_DIR."include/footer-catalog-menu.php"], false, ['HIDE_ICONS' => 'Y']);?>
					</div>
				</div>
				<div class="footer__column">
				<?/*?>
					<div class="footer__title">Каталог <i class="far fa-chevron-down"></i></div>
					<div class="footer__content">
						<?$APPLICATION->IncludeComponent("bitrix:main.include", "", ["AREA_FILE_SHOW" => "file", "PATH" => SITE_DIR."include/footer-catalog-menu.php"], false, ['HIDE_ICONS' => 'Y']);?>
					</div>
				<?*/?>
				</div>
				<div class="footer__column">
					<?$APPLICATION->IncludeComponent("bitrix:menu", "footer", ["ALLOW_MULTI_SELECT" => "N", "DELAY" => "N", "MAX_LEVEL" => "1", "MENU_THEME" => "site", "ROOT_MENU_TYPE" => "bottom", "USE_EXT" => "N"]);?>
				</div>
				<div class="footer__column">
					<div class="footer__title"><a href="/contacts/">Контакты</a> <i class="far fa-chevron-down"></i></div>
					<div class="footer__content">
						<a class="footer__phone" href="tel:<?=preg_replace('/[^0-9+]/', '', \COption::GetOptionString("askaron.settings", "UF_PHONE_1"))?>"><?=\COption::GetOptionString("askaron.settings", "UF_PHONE_1")?></a>
						<p><?=\COption::GetOptionString("askaron.settings", "UF_ADDRESS")?></p>
						<p class="footer__mail"><strong>Электронная почта:</strong> <a href="mailto:<?=\COption::GetOptionString("askaron.settings", "UF_EMAIL")?>"><?=\COption::GetOptionString("askaron.settings", "UF_EMAIL")?></a></p>
						<br>
						<p><strong>Связаться с нами</strong></p>
						<ul class="list-socials">
							<li><a target="_blank" href="<?=\COption::GetOptionString("askaron.settings", "UF_TG")?>"><img src="<?=TMPL_URL?>/img/tg.svg" alt="Telegram"></a></li>
							<li><a target="_blank" href="<?=\COption::GetOptionString("askaron.settings", "UF_MAX")?>"><img src="<?=TMPL_URL?>/img/logo.svg" alt="MAX"></a></li>
						</ul>
						<?php
							$pksSchemaPhone = preg_replace(
								'/[^0-9+]/',
								'',
								(string)\COption::GetOptionString('askaron.settings', 'UF_PHONE_1')
							);
							include $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/seo-schema-store.php';
						?>
					</div>
				</div>
			</div>
		</div>
		<div class="footer__bottom">
			<div class="container">
				<div class="footer__wrapper">
					<div class="footer__links">
						<a href="/privacy-policy/">Политика конфиденциальности</a>
						<a href="/soglasie/">Согласие на обработку персональных данных</a>
					</div>
					<div class="copyright">© Copyright <?=date('Y')?> г.</div>
					<div class="create">Сделано в <a href="https://sheer.ru" target="_blank"><img src="<?=TMPL_URL?>/img/sheer.svg" alt=""></a></div>
				</div>
			</div>
		</div>
	</footer>
</div>
<?php if (pksMob()) include __DIR__ . '/mob/nav.php'; ?>

<div class="cookies-modal" style="display: none;">
	<span>Мы используем cookies для быстрой и удобной работы сайта. Продолжая пользоваться сайтом, вы принимаете <a class="cookie-policy-link" href="/privacy-policy/">условия обработки персональных данных</a></span>
	<div class="cookies-btns">
		<div class="cookies-btn yes-cookie">Согласен</div>
		<div class="cookies-btn no-cookie">Не согласен</div>
	</div>
	<button type="button" class="cookie-policy-button">✕</button>
</div>

<div id="modal-buy-click" class="modal-block" style="display:none;">
	<div class="modal-wrap">
		<?$APPLICATION->IncludeComponent("bitrix:main.include", "", ["AREA_FILE_SHOW" => "file", "PATH" => SITE_DIR."include/forms/buy-click.php"], false, ['HIDE_ICONS' => 'Y']);?>
	</div>
</div>

<div id="modal-call-b2b" class="modal-block" style="display:none;">
	<div class="modal-wrap">
		<?$APPLICATION->IncludeComponent("bitrix:main.include", "", ["AREA_FILE_SHOW" => "file", "PATH" => SITE_DIR."include/forms/call-b2b.php"], false, ['HIDE_ICONS' => 'Y']);?>
	</div>
</div>

<div id="modal-get-price" class="modal-block" style="display:none;">
	<div class="modal-wrap">
		<?$APPLICATION->IncludeComponent("bitrix:main.include", "", ["AREA_FILE_SHOW" => "file", "PATH" => SITE_DIR."include/forms/get-price.php"], false, ['HIDE_ICONS' => 'Y']);?>
	</div>
</div>

<div id="modal-buy-ok" class="modal-block" style="display:none;">
	<div class="modal-wrap">
		<div class="row">
			<div class="col-md-12">
				<div class="item-form js-goods-name"></div>
				<div class="item-form item-form-btns">
					<a href="#" class="btn-main btn-main--secondary" onclick="$.fancybox.close(); return false;">Продолжить покупки</a>
					<a href="/personal/order/make/" class="btn-main">Оформить заказ</a>
				</div>
			</div>
		</div>
	</div>
</div>


<!--[if lt IE 9]>
	<script src="<?=TMPL_URL?>/libs/html5shiv/es5-shim.min.js"></script>
	<script src="<?=TMPL_URL?>/libs/html5shiv/html5shiv.min.js"></script>
	<script src="<?=TMPL_URL?>/libs/html5shiv/html5shiv-printshiv.min.js"></script>
	<script src="<?=TMPL_URL?>/libs/respond/respond.min.js"></script>
<![endif]-->

<!-- Yandex.Metrika counter -->
<script type="text/javascript">
    (function(m,e,t,r,i,k,a){
        m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};
        m[i].l=1*new Date();
        for (var j = 0; j < document.scripts.length; j++) {if (document.scripts[j].src === r) { return; }}
        k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)
    })(window, document,'script','https://mc.yandex.ru/metrika/tag.js?id=108265508', 'ym');

    ym(108265508, 'init', {ssr:true, webvisor:true, trackHash:true, clickmap:true, ecommerce:"dataLayerCustom", referrer: document.referrer, url: location.href, accurateTrackBounce:true, trackLinks:true});
</script>
<noscript><div><img src="https://mc.yandex.ru/watch/108265508" style="position:absolute; left:-9999px;" alt="" /></div></noscript>
<!-- /Yandex.Metrika counter -->

<?php
	use Bitrix\Main\Page\Asset;
	
	Asset::getInstance()->addJs(TMPL_URL . '/libs/fancybox-master/dist/jquery.fancybox.min.js');
	Asset::getInstance()->addJs(TMPL_URL . '/libs/slick-1.5.9/slick/slick.min.js');
	Asset::getInstance()->addJs(TMPL_URL . '/libs/mask/jquery.maskedinput.js');
	Asset::getInstance()->addJs(TMPL_URL . '/libs/ion.rangeSlider-master/js/ion.rangeSlider.min.js');
	Asset::getInstance()->addJs('https://api-maps.yandex.ru/2.0/?load=package.full&apikey=358e724f-9981-4c26-b3fd-2193477f6989&lang=ru_RU');
	
	Asset::getInstance()->addJs(TMPL_URL . '/js/jquery.cookie.js');
	Asset::getInstance()->addJs(TMPL_URL . '/js/common.js?v='.(int)@filemtime($_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/js/common.js'));
	Asset::getInstance()->addJs(TMPL_URL . '/js/app.js?v='.(int)@filemtime($_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/js/app.js'));
	if (pksMob()) Asset::getInstance()->addJs(TMPL_URL . '/mob/mob.js?v='.(int)@filemtime(__DIR__ . '/mob/mob.js'));
?>

</body>
</html>
