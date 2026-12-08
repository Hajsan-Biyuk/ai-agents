<?php
// Опт (08.12.2026): количество товара в корзине для счётчика в карточке, когда товар уже в корзине.
// GET ?ids=1,2 — текущее количество по товарам; POST id, quantity, sessid — поменять количество.
define("STOP_STATISTICS", true);
define("NO_AGENT_CHECK", true);
require $_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php";

use Bitrix\Main\Loader;
use Bitrix\Sale;

header("Content-Type: application/json; charset=UTF-8");
if (!Loader::includeModule("sale") || !Loader::includeModule("catalog")) {
    echo "{}";
    die();
}

$request = \Bitrix\Main\Context::getCurrent()->getRequest();
$basket = Sale\Basket::loadItemsForFUser(Sale\Fuser::getId(), SITE_ID);

if ($request->isPost()) {
    if (!check_bitrix_sessid()) {
        http_response_code(403);
        echo '{"error":"sessid"}';
        die();
    }
    $id = (int) $request->getPost("id");
    $quantity = (float) $request->getPost("quantity");
    $item = null;
    foreach ($basket as $basketItem) {
        if ((int) $basketItem->getProductId() === $id && !$basketItem->isDelay()) {
            $item = $basketItem;
            break;
        }
    }
    if (!$item || $quantity <= 0) {
        echo '{"error":"item"}';
        die();
    }
    $result = $item->setField("QUANTITY", $quantity);
    if ($result->isSuccess()) {
        $result = $basket->save();
    }
    echo json_encode(
        [
            "id" => $id,
            "quantity" => $item->getQuantity(),
            "ok" => $result->isSuccess(),
            "error" => implode("; ", $result->getErrorMessages()),
        ],
        JSON_UNESCAPED_UNICODE
    );
    die();
}

$ids = array_filter(array_map("intval", explode(",", (string) $request->get("ids"))));
$out = [];
foreach ($basket as $basketItem) {
    if (!$basketItem->isDelay() && in_array((int) $basketItem->getProductId(), $ids, true)) {
        $out[$basketItem->getProductId()] = $basketItem->getQuantity();
    }
}
echo json_encode($out ?: new stdClass());
