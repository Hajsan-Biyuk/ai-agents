<?php
// Sheer 16.12.2026, goroddverei34.ru (s2):
// 1) «Адрес доставки» и «Индекс» (физлицо 26/23, юрлицо 38/35) — только при «Доставке курьером» (5):
//    при самовывозе полей нет и они не обязательны (штатная привязка свойства заказа к доставке).
// 2) Публичная оферта выключена (Аспро SHOW_OFFER = N): ссылка в «1 клик» и в заказе вела на 404.
// Запуск: tools/pickup_offer.sh check|apply|rollback (через run_php_once бриджа).
use Bitrix\Main\Config\Option;
use Bitrix\Main\Loader;
use Bitrix\Sale\Internals\OrderPropsRelationTable;

Loader::includeModule("sale");
$mode = "__MODE__";
const COURIER = 5;
const PROPS = [23, 26, 35, 38];

$state = function () {
    $rel = [];
    $r = OrderPropsRelationTable::getList([
        "filter" => ["@PROPERTY_ID" => PROPS],
        "order" => ["PROPERTY_ID" => "ASC"],
    ]);
    while ($x = $r->fetch()) {
        $rel[] = $x["PROPERTY_ID"] . ":" . $x["ENTITY_TYPE"] . $x["ENTITY_ID"];
    }
    return [
        "rel" => implode(",", $rel),
        "offer" => Option::get("aspro.premier", "SHOW_OFFER", "", "s2"),
    ];
};
$was = ["rel" => "", "offer" => "Y"];
$new = [
    "rel" => implode(
        ",",
        array_map(function ($p) {
            return $p . ":D" . COURIER;
        }, PROPS),
    ),
    "offer" => "N",
];
$set = function ($to) {
    foreach (PROPS as $p) {
        $r = OrderPropsRelationTable::getList(["filter" => ["=PROPERTY_ID" => $p]]);
        while ($x = $r->fetch()) {
            OrderPropsRelationTable::delete([
                "PROPERTY_ID" => $x["PROPERTY_ID"],
                "ENTITY_ID" => $x["ENTITY_ID"],
                "ENTITY_TYPE" => $x["ENTITY_TYPE"],
            ]);
        }
        if ($to["rel"] !== "") {
            $res = OrderPropsRelationTable::add([
                "PROPERTY_ID" => $p,
                "ENTITY_ID" => COURIER,
                "ENTITY_TYPE" => "D",
            ]);
            if (!$res->isSuccess()) {
                return implode("; ", $res->getErrorMessages());
            }
        }
    }
    Option::set("aspro.premier", "SHOW_OFFER", $to["offer"], "s2");
    return "";
};

$s = $state();
echo "сейчас: ", json_encode($s), "\n";
echo "Аспро видит SHOW_OFFER: ",
    CPremier::GetFrontParametrsValues("s2")["SHOW_OFFER"] ?? "-",
    "\n";
echo "как было: ", $s === $was ? "да" : "нет", ", как надо: ", $s === $new ? "да" : "нет", "\n";
if ($mode === "check") {
    exit();
}
[$from, $to] = $mode === "rollback" ? [$new, $was] : [$was, $new];
if ($s === $to) {
    exit("уже сделано\n");
}
if ($s !== $from) {
    exit("STOP: состояние не то, что ожидалось — сверить вручную\n");
}
$err = $set($to);
$s = $state();
if ($err !== "" || $s !== $to) {
    $set($from);
    exit("STOP: $err не записалось, откат: " . json_encode($state()) . "\n");
}
echo "записано: ", json_encode($s), "\nDONE\n";
