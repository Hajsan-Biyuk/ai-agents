<?php
// Sheer 16.12.2026, goroddverei34.ru (s2): доставка курьером (5) — только Волгоград и Волжский, самовывоз (6) — вся Россия;
// в оформлении по умолчанию Волгоград и индекс 400000. До правки у 5 и 6 было ограничение «по местоположению» с пустым
// списком — ни один адрес не проходил, заказ из корзины оформить было нельзя.
// Запуск: tools/delivery_volgograd.sh check|apply|rollback (через run_php_once бриджа).
use Bitrix\Main\Loader;
use Bitrix\Sale;
use Bitrix\Sale\Delivery\DeliveryLocationTable;
use Bitrix\Sale\Internals\OrderPropsTable;

Loader::includeModule("sale");
Loader::includeModule("catalog");
$mode = "__MODE__";

const VGG = "0000426112"; // Волгоград
const VLZ = "0000428505"; // Волжский
const KAM = "0000428878"; // Камышин (область, не курьер)
const MSK = "0000073738"; // Москва
const RUS = "0000028023"; // Россия

// [что было до правки, что должно стать]
$links = [5 => [[], [VGG, VLZ]], 6 => [[], [RUS]]];
$defaults = [
    23 => ["101000", "400000"],
    25 => [MSK, VGG],
    35 => ["101000", "400000"],
    37 => ["", VGG],
];

$state = function () {
    $out = ["links" => [], "defaults" => []];
    foreach ([5, 6] as $d) {
        $codes = [];
        $r = DeliveryLocationTable::getList([
            "filter" => ["=DELIVERY_ID" => $d],
            "select" => ["LOCATION_CODE", "LOCATION_TYPE"],
        ]);
        while ($y = $r->fetch()) {
            $codes[] =
                $y["LOCATION_CODE"] . ($y["LOCATION_TYPE"] === "G" ? ":G" : "");
        }
        sort($codes);
        $out["links"][$d] = $codes;
    }
    foreach ([23, 25, 35, 37] as $p) {
        $row = OrderPropsTable::getById($p)->fetch();
        $out["defaults"][$p] = (string) $row["DEFAULT_VALUE"];
    }
    return $out;
};
$want = function ($i) use ($links, $defaults) {
    $out = ["links" => [], "defaults" => []];
    foreach ($links as $d => $v) {
        $c = $v[$i];
        sort($c);
        $out["links"][$d] = $c;
    }
    foreach ($defaults as $p => $v) {
        $out["defaults"][$p] = $v[$i];
    }
    return $out;
};
$set = function ($i) use ($links, $defaults) {
    foreach ($links as $d => $v) {
        DeliveryLocationTable::resetMultipleForOwner($d, ["L" => $v[$i]]);
    }
    foreach ($defaults as $p => $v) {
        $res = OrderPropsTable::update($p, ["DEFAULT_VALUE" => $v[$i]]);
        if (!$res->isSuccess()) {
            echo "ERR prop $p: " .
                implode("; ", $res->getErrorMessages()) .
                "\n";
        }
    }
};
// Расчёт без сохранения: какие доставки увидит покупатель с товаром 4489 в корзине.
$simulate = function ($pt, $loc) {
    $order = Sale\Order::create("s2", null);
    $order->setPersonTypeId($pt);
    $basket = Sale\Basket::create("s2");
    $item = $basket->createItem("catalog", 4489);
    $item->setFields([
        "QUANTITY" => 1,
        "CURRENCY" => "RUB",
        "LID" => "s2",
        "PRODUCT_PROVIDER_CLASS" => "\Bitrix\Catalog\Product\CatalogProvider",
    ]);
    $order->setBasket($basket);
    $order->getPropertyCollection()->getDeliveryLocation()->setValue($loc);
    $shipment = $order->getShipmentCollection()->createItem();
    foreach ($basket as $bi) {
        $shipment
            ->getShipmentItemCollection()
            ->createItem($bi)
            ->setQuantity($bi->getQuantity());
    }
    $ids = array_keys(
        Sale\Delivery\Services\Manager::getRestrictedObjectsList($shipment),
    );
    sort($ids);
    return $ids;
};
$check = function () use ($simulate) {
    $ok = true;
    $exp = [VGG => [5, 6], VLZ => [5, 6], KAM => [6], MSK => [6]];
    $names = [
        VGG => "Волгоград",
        VLZ => "Волжский",
        KAM => "Камышин",
        MSK => "Москва",
    ];
    foreach ([3 => "физлицо", 4 => "юрлицо"] as $pt => $ptName) {
        foreach ($exp as $loc => $e) {
            $got = $simulate($pt, $loc);
            $good = $got === $e;
            $ok = $ok && $good;
            echo ($good ? "ok " : "!! ") .
                "$ptName {$names[$loc]}: доставки [" .
                implode(",", $got) .
                "], ждём [" .
                implode(",", $e) .
                "]\n";
        }
    }
    return $ok;
};

$now = $state();
echo "сейчас: " . json_encode($now) . "\n";
if ($mode === "check") {
    $check();
} elseif ($mode === "apply") {
    if ($now == $want(1)) {
        echo "уже применено\n";
        $check();
    } elseif ($now != $want(0)) {
        echo "STOP: состояние не как до правки — сверить вручную\n";
    } else {
        $set(1);
        $after = $state();
        echo "после: " . json_encode($after) . "\n";
        if ($after != $want(1) || !$check()) {
            $set(0);
            echo "ОТКАТ: проверка не прошла, вернул как было: " .
                json_encode($state()) .
                "\n";
        } else {
            echo "DONE\n";
        }
    }
} elseif ($mode === "rollback") {
    $set(0);
    echo "вернул: " . json_encode($state()) . "\n";
}
