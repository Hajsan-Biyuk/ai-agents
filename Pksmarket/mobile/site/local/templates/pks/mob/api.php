<?php
/**
 * Корзина мобильной версии: POST id (товар), q (сколько должно быть в корзине, 0 — убрать), cart=1 — вернуть и блок корзины.
 * Количество ставится точным числом, поэтому повторный запрос не задваивает заказ. Цена города — тот же провайдер, что в ajax.php.
 */
define('NO_KEEP_STATISTIC', true);
define('STOP_STATISTICS', true);
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';
require_once __DIR__ . '/on.php';

use Bitrix\Sale;

header('Content-Type: application/json; charset=utf-8');
$error = '';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_bitrix_sessid()) {
	http_response_code(403);
	echo json_encode(['error' => 'Страница устарела, обновите её.'], JSON_UNESCAPED_UNICODE);
	die();
}
\Bitrix\Main\Loader::includeModule('sale');
\Bitrix\Main\Loader::includeModule('catalog');
getCurrentCity();

$id = (int)($_POST['id'] ?? 0);
if ($id > 0) {
	$q = max(0, min(9999, (int)($_POST['q'] ?? 0)));
	$basket = Sale\Basket::loadItemsForFUser(Sale\Fuser::getId(), SITE_ID);
	$found = null;
	foreach ($basket as $item) {
		if ((int)$item->getProductId() === $id && !$item->isDelay()) {
			$found = $item;
			break;
		}
	}
	if ($found) {
		$res = $q > 0 ? $found->setField('QUANTITY', $q) : $found->delete();
		if ($res->isSuccess()) $res = $basket->save();
		if (!$res->isSuccess()) $error = implode(' ', $res->getErrorMessages());
	} elseif ($q > 0 && !Add2BasketByProductID($id, $q, ['PRODUCT_PROVIDER_CLASS' => 'CCatalogProductProviderCustom'], [])) {
		$ex = $APPLICATION->GetException();
		$error = $ex ? $ex->GetString() : 'Не удалось добавить товар.';
	}
}

$out = pksMobCart();
$out['q'] = (object)$out['q'];
if ($error !== '') $out['error'] = strip_tags($error);
if (($_POST['cart'] ?? '') === '1') {
	ob_start();
	include __DIR__ . '/cart.php';
	$out['html'] = ob_get_clean();
}
echo json_encode($out, JSON_UNESCAPED_UNICODE);
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_after.php';
