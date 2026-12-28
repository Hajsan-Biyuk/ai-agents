<?php
/** Нижняя панель и шторка «Связаться» (подключается в footer.php). */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

$mPath = (string)$APPLICATION->GetCurPage(false);
$mCart = pksMobCart();
$mOpt = static function ($code) { return trim((string)COption::GetOptionString('askaron.settings', $code)); };
$mCheckout = strpos($mPath, '/personal/order/make/') === 0 && !isset($_GET['ORDER_ID']);
if (!$mCheckout) {
	$mActive = $mPath === '/' ? 'home' : (strpos($mPath, '/followers/') === 0 ? 'heart' : (strpos($mPath, '/personal/cart/') === 0 ? 'cart' : (strpos($mPath, '/catalog/') === 0 && empty($GLOBALS['PKS_M_CARD']) ? 'catalog' : '')));
	?>
<nav class="m-nav m-only" aria-label="Основные разделы">
	<?php foreach (['home' => ['/', 'Главная'], 'catalog' => ['/catalog/', 'Каталог'], 'heart' => ['/followers/', 'Избранное'], 'cart' => ['/personal/cart/', 'Корзина']] as $mKey => $mItem) { ?>
	<a href="<?=$mItem[0]?>"<?=$mActive === $mKey ? ' class="is-on" aria-current="page"' : ''?>><?=pksMobIcon('nav-' . $mKey)?><?=$mItem[1]?><?php if ($mKey === 'cart') { ?><span class="m-nav__n" data-m-count<?=$mCart['n'] ? '' : ' hidden'?>><?=$mCart['n']?></span><?php } ?></a>
	<?php } ?>
	<button type="button" data-m-sheet="m-contact"><?=pksMobIcon('nav-phone')?>Связаться</button>
</nav>
<?php } ?>
<div class="m-sheet m-only" id="m-contact" role="dialog" aria-modal="true" aria-label="Связаться с нами" hidden>
	<div class="m-sheet__box">
		<div class="m-sheet__head"><b>Связаться с нами</b><button type="button" class="m-sheet__x" data-m-close aria-label="Закрыть"><?=pksMobIcon('close')?></button></div>
		<?php foreach (array_filter([$mOpt('UF_PHONE_1'), $mOpt('UF_PHONE_2')]) as $mPhone) { ?>
		<a class="m-link" href="tel:<?=preg_replace('/[^0-9+]/', '', $mPhone)?>"><?=pksMobIcon('phone')?><span><b><?=htmlspecialcharsbx($mPhone)?></b>Позвонить</span></a>
		<?php } ?>
		<button type="button" class="m-link" data-m-chat hidden><?=pksMobIcon('chat')?><span><b>Чат на сайте</b>Ответим на вопросы по товарам</span></button>
		<div class="m-links">
			<?php foreach (['UF_TG' => ['tg', 'Telegram'], 'UF_MAX' => ['max', 'MAX']] as $mCode => $mNet) if ($mOpt($mCode) !== '') { ?>
			<a class="m-link" target="_blank" rel="noopener" href="<?=htmlspecialcharsbx($mOpt($mCode))?>"><img src="<?=TMPL_URL?>/img/<?=$mNet[0]?>.svg" alt="" width="24" height="24" loading="lazy"><span><b><?=$mNet[1]?></b></span></a>
			<?php } ?>
		</div>
		<form class="js-form m-form">
			<input name="action" type="hidden" value="send-form">
			<input name="form-name" type="hidden" value="lead">
			<input name="form-title" type="hidden" value="Связаться с менеджером">
			<b class="m-form__t">Перезвоним вам</b>
			<div class="item-form"><input name="usr-name" type="text" placeholder="Имя" autocomplete="name" required></div>
			<div class="item-form"><input name="usr-tel" type="tel" placeholder="Телефон" class="input-phone" inputmode="numeric" autocomplete="tel" required></div>
			<div class="item-form">
				<select name="usr-city" aria-label="Город" required>
					<option value="" disabled selected>Выберите город</option>
					<option>Краснодар</option>
					<option>Симферополь</option>
					<option>Мариуполь</option>
				</select>
			</div>
			<label class="m-check"><input name="soglasie-mob" type="checkbox" value="Я даю согласие на обработку моих персональных данных" required><span><?=SOGLASIE?></span></label>
			<button type="submit" class="m-btn m-btn--red">Отправить</button>
		</form>
	</div>
</div>
<div class="m-toast m-only" role="status" aria-live="polite" hidden></div>
<script>window.pksM = <?=json_encode(['api' => SITE_TEMPLATE_PATH . '/mob/api.php', 'q' => (object)$mCart['q'], 'n' => $mCart['n']])?>;</script>
