<?php
/**
 * Первый экран карточки товара на телефоне (макет, экран 3). Подключается из template.php и template_v2.php после H1.
 * Берёт готовые $arResult, $price, $showPrice, $name. Площадь листа считает v2_data.php — та же, что в карточке v2.
 */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
$GLOBALS['PKS_M_CARD'] = true;

(static function (array $arResult, float $mPrice, string $mName): void {
	$h = static function ($s) { return htmlspecialcharsbx((string)$s); };
	$id = (int)$arResult['ID'];
	$canBuy = !empty($arResult['CAN_BUY']) && $mPrice > 0;
	$own = $arResult['PROPERTIES']['V2_UNIT']['VALUE'] ?? '';
	$measure = trim((string)($arResult['ITEM_MEASURE']['TITLE'] ?? $arResult['CATALOG_MEASURE_NAME'] ?? 'шт'));
	$unit = pksMobUnit($measure, $own);
	$grams = (float)($arResult['PRODUCT']['WEIGHT'] ?? $arResult['CATALOG_WEIGHT'] ?? 0);

	$photos = [];
	foreach ((array)($arResult['MORE_PHOTO'] ?? []) as $ph) {
		$f = empty($ph['ID']) ? null : CFile::ResizeImageGet($ph['ID'], ['width' => 1200, 'height' => 1200], BX_RESIZE_IMAGE_PROPORTIONAL);
		if (!empty($f['src'])) $photos[] = $f['src'];
	}
	$photos = array_values(array_unique($photos)) ?: [TMPL_URL . '/img/no_photo.png'];

	// Калькулятор: площадь заполнена явно либо это лист (гипсокартон, плиты). У утеплителя длина и ширина — одной плиты, а продаётся упаковка.
	$area = pksMobArea($arResult);
	?>
<div class="m-card m-only" data-m-card="<?=$id?>" data-price="<?=$mPrice?>">
	<div class="m-gal">
		<div class="m-gal__track">
			<?php foreach ($photos as $i => $src) { ?><a href="<?=$h($src)?>" data-fancybox="m-card"><img src="<?=$h($src)?>" alt="<?=$h($arResult['~NAME'] ?? $mName)?>"<?=$i ? ' loading="lazy"' : ''?>></a><?php } ?>
		</div>
		<div class="m-gal__dots"><?php foreach ($photos as $i => $src) { ?><i<?=$i ? '' : ' class="is-on"'?>></i><?php } ?></div>
		<div class="add-favorite js-followers-btn<?=is_followers($id) ? ' active' : ''?>" product_id="<?=$id?>" role="button" aria-label="В избранное"><i class="far fa-heart"></i></div>
	</div>
	<div class="m-card__price">
		<div><?php if ($mPrice > 0) { ?><b><?=pksMobMoney($mPrice)?></b><?=$unit !== '' ? '<span>/ ' . $h($unit) . '</span>' : ''?><?php } else { ?><b class="m-ask">Цена по запросу</b><?php } ?></div>
		<div class="m-stock<?=$canBuy ? '' : ' m-stock--order'?>"><?=$canBuy ? 'В наличии' : 'Под заказ'?></div>
	</div>
	<?php if ($canBuy) { ?>
	<div class="m-card__qty">
		<div><b>Количество</b><?php if ($grams > 0) { ?>Вес <?=pksMobWeight($grams)?><?=$unit !== '' ? ' / ' . $h($unit) : ''?><?php } ?></div>
		<div class="m-step" data-m-step>
			<button type="button" data-d="-1" aria-label="Меньше"><?=pksMobIcon('minus')?></button>
			<input type="text" inputmode="numeric" maxlength="4" value="1" aria-label="Количество">
			<button type="button" data-d="1" aria-label="Больше"><?=pksMobIcon('plus')?></button>
		</div>
	</div>
	<?php if ($area > 0) { ?>
	<button type="button" class="m-help m-help--calc" data-m-sheet="m-calc"><span class="m-help__ic"><?=pksMobIcon('calc')?></span><span class="m-help__t"><b>Рассчитать количество</b>По площади помещения</span><?=pksMobIcon('arrow')?></button>
	<?php } ?>
	<?php } ?>
	<div class="m-way"><?=pksMobIcon('warehouse')?><div><b>Самовывоз — бесплатно</b>Со склада в <?=pksMobCityIn()?></div></div>
	<div class="m-way"><?=pksMobIcon('truck')?><div><b><?=$canBuy ? 'Доставка 1–2 дня' : 'Доставка'?></b><?=$canBuy ? 'Стоимость по запросу' : 'Срок и стоимость уточнит менеджер'?></div></div>
	<div class="m-bar m-bar--card">
		<?php if ($canBuy) { ?>
		<div class="m-bar__row">
			<div class="m-bar__l">Стоимость<b data-m-total><?=pksMobMoney($mPrice)?></b></div>
			<button type="button" class="m-btn m-btn--red" data-m-add><?=pksMobIcon('cart')?><span>В корзину</span></button>
		</div>
		<button type="button" class="m-btn m-btn--text" data-m-order="<?=$h($mName)?>" data-title="Быстрый заказ">Быстрый заказ</button>
		<?php } else { ?>
		<button type="button" class="m-btn m-btn--red" data-m-order="<?=$h($mName)?>" data-title="Под заказ">Под заказ</button>
		<?php } ?>
	</div>
</div>
	<?php if ($canBuy && $area > 0) { $GLOBALS['PKS_M_CALC'] = true; // окно общее: на компьютере его открывает кнопка в template.php ?>
	<div class="m-sheet" id="m-calc" role="dialog" aria-modal="true" aria-label="Рассчитать количество" data-area="<?=$area?>" data-grams="<?=$grams?>" hidden>
		<div class="m-sheet__box">
			<div class="m-sheet__head"><b>Рассчитать количество</b><button type="button" class="m-sheet__x" data-m-close aria-label="Закрыть"><?=pksMobIcon('close')?></button></div>
			<label class="m-field"><input type="text" inputmode="decimal" placeholder=" " value="20" data-m-area><span>Площадь, м²</span></label>
			<div class="m-calc__l">Запас на подрезку</div>
			<div class="m-seg m-seg--3"><label><input type="radio" name="m-reserve" value="0"><span>Без запаса</span></label><label><input type="radio" name="m-reserve" value="10" checked><span>10%</span></label><label><input type="radio" name="m-reserve" value="15"><span>15%</span></label></div>
			<div class="m-calc__r"><div>Нужно<b data-m-calc-n></b></div><div>Стоимость<b data-m-calc-sum></b></div><?php if ($grams > 0) { ?><div>Вес<b data-m-calc-w></b></div><?php } ?></div>
			<p class="m-calc__n">1 <?=$h($unit ?: 'шт.')?> — <?=str_replace('.', ',', (string)round($area, 3))?> м². Расчёт примерный, точное количество подскажет менеджер.</p>
			<button type="button" class="m-btn m-btn--red" data-m-calc-ok>Подставить количество</button>
		</div>
	</div>
	<?php } ?>
	<?php
})($arResult, $showPrice ? (float)$price['RATIO_PRICE'] : 0.0, (string)$name);
