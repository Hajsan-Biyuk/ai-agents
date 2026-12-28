<?php
/** Мобильная корзина (макет Figma, экран 4). Подключается из mob/cart.php, количество меняет mob.js через mob/api.php. */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
/** @var array $arResult */

$rows = array_filter((array)($arResult['GRID']['ROWS'] ?? []), static function ($r) {
	return ($r['DELAY'] ?? 'N') !== 'Y';
});
if (!$rows) { ?>
<div class="m-empty">
	<p>В корзине пока пусто</p>
	<a href="/catalog/" class="m-btn m-btn--red">Перейти в каталог</a>
</div>
<?php return; }

\Bitrix\Main\Loader::includeModule('iblock');
$photo = $ownUnit = [];
$rs = CIBlockElement::GetList([], ['IBLOCK_ID' => CATALOG, 'ID' => array_column($rows, 'PRODUCT_ID')], false, false, ['ID', 'PREVIEW_PICTURE', 'DETAIL_PICTURE', 'PROPERTY_V2_UNIT']);
while ($e = $rs->Fetch()) {
	$f = CFile::ResizeImageGet($e['PREVIEW_PICTURE'] ?: $e['DETAIL_PICTURE'], ['width' => 300, 'height' => 300], BX_RESIZE_IMAGE_PROPORTIONAL);
	$photo[$e['ID']] = $f['src'] ?? '';
	$ownUnit[$e['ID']] = (string)$e['PROPERTY_V2_UNIT_VALUE'];
}
$weight = 0;
$allWeighed = true;
$pieces = 0;
$units = $names = [];
foreach ($rows as $r) {
	$w = (float)$r['WEIGHT'] * (float)$r['QUANTITY'];
	if ($w <= 0) $allWeighed = false;
	$weight += $w;
	$pieces += (float)$r['QUANTITY'];
	$units[$r['MEASURE_TEXT'] ?? $r['MEASURE_NAME'] ?? 'шт'] = 1;
	$names[] = trim(preg_replace('/\s+/u', ' ', htmlspecialcharsback((string)$r['NAME']))) . ' × ' . (float)$r['QUANTITY'];
}
$h = static function ($s) { return htmlspecialcharsbx((string)$s); };
?>
<div class="m-cart__sum"><?=num_word(count($rows), ['товар', 'товара', 'товаров'], true)?><?php if (count($units) === 1) { ?> · <?=$pieces?> <?=$h(pksMobUnit(key($units)))?><?php } ?></div>
<?php foreach ($rows as $r) {
	$pid = (int)$r['PRODUCT_ID'];
	$unit = pksMobUnit($r['MEASURE_TEXT'] ?? $r['MEASURE_NAME'] ?? 'шт', $ownUnit[$pid] ?? '');
	$w = pksMobWeight((float)$r['WEIGHT'] * (float)$r['QUANTITY']);
	$ok = ($r['CAN_BUY'] ?? 'Y') === 'Y';
	?>
<div class="m-pos" data-m-pos="<?=$pid?>">
	<div class="m-pos__top">
		<a class="m-pos__img" href="<?=$h($r['DETAIL_PAGE_URL'])?>"><img src="<?=$h($photo[$pid] ?? '' ?: TMPL_URL . '/img/no_photo.png')?>" alt=""></a>
		<div class="m-pos__txt">
			<a class="m-pos__name" href="<?=$h($r['DETAIL_PAGE_URL'])?>"><?=$r['NAME']?></a>
			<div class="m-pos__price"><?=pksMobMoney($r['PRICE'])?><?=$unit !== '' ? ' / ' . $h($unit) : ''?></div>
			<div class="m-stock<?=$ok ? '' : ' m-stock--no'?>"><?=$ok ? 'В наличии' : 'Нет в наличии'?></div>
		</div>
		<button type="button" class="m-pos__del" data-m-del aria-label="Удалить из корзины"><?=pksMobIcon('trash')?></button>
	</div>
	<div class="m-pos__row">
		<div class="m-step" data-m-step>
			<button type="button" data-d="-1" aria-label="Меньше"><?=pksMobIcon('minus')?></button>
			<input type="text" inputmode="numeric" maxlength="4" value="<?=(float)$r['QUANTITY']?>" aria-label="Количество">
			<button type="button" data-d="1" aria-label="Больше"><?=pksMobIcon('plus')?></button>
		</div>
		<div class="m-pos__sum"><?=pksMobMoney((float)$r['PRICE'] * (float)$r['QUANTITY'])?></div>
	</div>
	<?php if ($w !== '') { ?><div class="m-pos__w">Вес позиции: <?=$w?></div><?php } ?>
</div>
<?php } ?>
<div class="m-note"><?=pksMobIcon('truck')?><div><b>Как получить заказ?</b>Самовывоз со склада — бесплатно.<br>Доставку рассчитаем по запросу.</div></div>
<?=pksMobHelp('Нужна консультация?')?>
<div class="m-bar m-bar--cart">
	<div class="m-bar__row">
		<div class="m-bar__l">Товары на сумму<b><?=pksMobMoney($arResult['allSum'])?></b></div>
		<?php if ($allWeighed) { ?><div class="m-bar__r">Общий вес<b><?=pksMobWeight($weight)?></b></div><?php } ?>
	</div>
	<a href="/personal/order/make/" class="m-btn m-btn--red">Оформить заказ<?=pksMobIcon('arrow')?></a>
	<button type="button" class="m-btn m-btn--line" data-m-order="<?=$h(implode('; ', $names))?>" data-title="Быстрый заказ">Купить в один клик</button>
</div>
