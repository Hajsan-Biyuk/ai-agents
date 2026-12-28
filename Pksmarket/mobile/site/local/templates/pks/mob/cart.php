<?php
/** Блок мобильной корзины: тот же компонент, что на /personal/cart/, поэтому цены, скидки и суммы совпадают. */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
global $APPLICATION;
$APPLICATION->IncludeComponent('bitrix:sale.basket.basket', 'mob', [
	'COUNT_DISCOUNT_4_ALL_QUANTITY' => 'N',
	'COLUMNS_LIST' => ['NAME', 'DISCOUNT', 'PRICE', 'QUANTITY', 'SUM', 'PROPS', 'DELETE', 'DELAY', 'WEIGHT'],
	'AJAX_MODE' => 'N',
	'PATH_TO_ORDER' => '/personal/order/make/',
	'HIDE_COUPON' => 'Y',
	'QUANTITY_FLOAT' => 'N',
	'PRICE_VAT_SHOW_VALUE' => 'N',
	'SET_TITLE' => 'N',
], false, ['HIDE_ICONS' => 'Y']);
