<?php
/**
 * Оформление заказа на телефоне (макет, экран 5). Подключается из sale.order.ajax/template.php рядом со штатной формой
 * (на телефоне она скрыта). Заказ создаёт тот же обработчик компонента (saveOrderAjax), поэтому письмо, Telegram и Битрикс24
 * уходят как раньше. Поля и списки — из компонента, ID свойств заказа — из настроек магазина.
 */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
/** @var array $arResult @var array $arParams @var string $signedParams @var CBitrixComponent $component */

$mJs = $arResult['JS_DATA'];
$h = static function ($s) { return htmlspecialcharsbx((string)$s); };
$mProp = []; // [тип плательщика][код] => поле формы
foreach (\Bitrix\Sale\Internals\OrderPropsTable::getList(['filter' => ['=ACTIVE' => 'Y', '=UTIL' => 'N'], 'select' => ['ID', 'CODE', 'PERSON_TYPE_ID']])->fetchAll() as $mRow) {
	$mProp[$mRow['PERSON_TYPE_ID']][$mRow['CODE']] = 'ORDER_PROP_' . $mRow['ID'];
}
$mPieces = $mWeight = 0;
$mWeighed = true;
$mUnits = [];
$mRows = array_column((array)($mJs['GRID']['ROWS'] ?? []), 'data');
foreach ($mRows as $mRow) {
	$mPieces += (float)$mRow['QUANTITY'];
	$mWeight += (float)$mRow['WEIGHT'] * (float)$mRow['QUANTITY'];
	if ((float)$mRow['WEIGHT'] <= 0) $mWeighed = false;
	$mUnits[$mRow['MEASURE_NAME'] ?? 'шт'] = 1;
}
$mSum = pksMobMoney($mJs['TOTAL']['ORDER_PRICE']);
$mDelivery = 0;
foreach ((array)$mJs['DELIVERY'] as $mRow) if (!$mDelivery || ($mRow['CHECKED'] ?? '') === 'Y') $mDelivery = (int)$mRow['ID'];
$mPay = [];
foreach ((array)$mJs['PAY_SYSTEM'] as $mRow) $mPay[(int)$mRow['ID']] = ['Наличные' => 'Наличными', 'Счет' => 'По счёту', 'Счёт' => 'По счёту'][trim($mRow['NAME'])] ?? trim($mRow['NAME']);
$mPick = pksPickupInfo();

$mField = static function (string $name, string $label, bool $req, array $attr = []) use ($h): string {
	$a = '';
	foreach ($attr + ['type' => 'text', 'class' => ''] as $k => $v) $a .= ' ' . $k . '="' . $h($v) . '"';
	return '<label class="m-field"><input name="' . $h($name) . '" placeholder=" "' . $a . ($req ? ' required' : '') . '><span>' . $h($label) . ($req ? ' <em>*</em>' : '') . '</span></label>';
};
?>
<form class="m-order m-only" id="m-order" method="post" novalidate data-url="<?=$h($component->getPath() . '/ajax.php')?>" data-sum="<?=$h($mJs['TOTAL']['ORDER_PRICE'])?>">
	<input type="hidden" name="via_ajax" value="Y">
	<input type="hidden" name="action" value="saveOrderAjax">
	<input type="hidden" name="<?=$h($arParams['ACTION_VARIABLE'])?>" value="saveOrderAjax">
	<input type="hidden" name="SITE_ID" value="<?=$h($component->getSiteId())?>">
	<input type="hidden" name="signedParamsString" value="<?=$h($signedParams)?>">
	<input type="hidden" name="location_type" value="code">
	<input type="hidden" name="BUYER_STORE" value="<?=$h($arResult['BUYER_STORE'])?>">
	<input type="hidden" name="DELIVERY_ID" value="<?=$mDelivery?>">

	<a class="m-back" href="/personal/cart/"><?=pksMobIcon('back')?>В корзину</a>
	<div class="m-order__h" role="heading" aria-level="1">Оформление заказа</div>
	<div class="m-order__sum">
		<div><b><?=num_word(count($mRows), ['товар', 'товара', 'товаров'], true)?><?php if (count($mUnits) === 1) { ?> · <?=$mPieces?> <?=$h(pksMobUnit(key($mUnits)))?><?php } ?></b><?php if ($mWeighed) { ?>Общий вес <?=pksMobWeight($mWeight)?><?php } ?></div>
		<strong><?=$mSum?></strong>
	</div>
	<div class="m-order__err" role="alert" hidden></div>

	<fieldset>
		<legend>Покупатель</legend>
		<div class="m-seg">
			<label><input type="radio" name="PERSON_TYPE" value="1" checked><span>Физлицо</span></label>
			<label><input type="radio" name="PERSON_TYPE" value="2"><span>Юрлицо</span></label>
		</div>
		<div data-person="1">
			<?=$mField($mProp[1]['FIO'], 'Имя', true, ['autocomplete' => 'name', 'maxlength' => 120])?>
			<?=$mField($mProp[1]['PHONE'], 'Телефон', true, ['type' => 'tel', 'inputmode' => 'numeric', 'autocomplete' => 'tel', 'class' => 'input-phone', 'data-check' => 'phone'])?>
			<button type="button" class="m-add" data-m-email><?=pksMobIcon('plus')?>Добавить e-mail (необязательно)</button>
			<div hidden><?=$mField($mProp[1]['EMAIL'], 'E-mail (необязательно)', false, ['type' => 'email', 'inputmode' => 'email', 'autocomplete' => 'email', 'data-check' => 'email', 'data-m-mail' => ''])?></div>
		</div>
		<div data-person="2" hidden>
			<?=$mField($mProp[2]['COMPANY'], 'Название компании', true, ['autocomplete' => 'organization', 'maxlength' => 200])?>
			<?=$mField($mProp[2]['INN'], 'ИНН', true, ['inputmode' => 'numeric', 'maxlength' => 12, 'data-check' => 'inn'])?>
			<?=$mField($mProp[2]['KPP'], 'КПП', false, ['inputmode' => 'numeric', 'maxlength' => 9])?>
			<?=$mField($mProp[2]['CONTACT_PERSON'], 'Контактное лицо', true, ['autocomplete' => 'name', 'maxlength' => 120])?>
			<?=$mField($mProp[2]['PHONE'], 'Телефон', true, ['type' => 'tel', 'inputmode' => 'numeric', 'autocomplete' => 'tel', 'class' => 'input-phone', 'data-check' => 'phone'])?>
			<?=$mField($mProp[2]['EMAIL'], 'E-mail для счёта', true, ['type' => 'email', 'inputmode' => 'email', 'autocomplete' => 'email', 'data-check' => 'email'])?>
		</div>
	</fieldset>

	<fieldset>
		<legend>Получение</legend>
		<div class="m-way2">
			<label><input type="radio" name="m-way" value="pickup" checked><span><b>Самовывоз</b>Бесплатно</span></label>
			<label><input type="radio" name="m-way" value="delivery"><span><b>Доставка</b>По запросу</span></label>
		</div>
		<p class="m-order__pick" data-way="pickup"><?=$h($mPick['address'])?>, <?=$h($mPick['hours'])?></p>
		<div data-way="delivery" hidden><?=$mField('m-address', 'Адрес доставки', true, ['autocomplete' => 'street-address', 'maxlength' => 300])?></div>
		<input type="hidden" name="m-pickup" value="<?=$h($mPick['address'])?>" data-prop-1="<?=$h($mProp[1]['ADDRESS'])?>" data-prop-2="<?=$h($mProp[2]['ADDRESS'])?>">
	</fieldset>

	<fieldset>
		<legend>Оплата</legend>
		<div class="m-seg">
			<?php foreach ($mPay as $mId => $mName) { ?><label><input type="radio" name="PAY_SYSTEM_ID" value="<?=$mId?>"<?=$mId === array_key_first($mPay) ? ' checked' : ''?>><span><?=$h($mName)?></span></label><?php } ?>
		</div>
	</fieldset>

	<label class="m-check"><input type="checkbox" name="m-agree" required><span>Соглашаюсь на <a href="/soglasie/" target="_blank">обработку персональных данных</a> и принимаю <a href="/privacy-policy/" target="_blank">политику конфиденциальности</a></span></label>

	<div class="m-bar m-bar--order">
		<div class="m-bar__row"><span>Товары на сумму</span><strong><?=$mSum?></strong></div>
		<button type="submit" class="m-btn m-btn--red">Отправить заказ<?=pksMobIcon('arrow')?></button>
	</div>
</form>
