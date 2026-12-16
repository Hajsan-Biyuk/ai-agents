<?php
// Sheer 16.12.2026: после заказа («Купить в 1 клик», «Быстрый заказ», корзина) — /thanks/?order=<номер> с составом заказа.
// Состав показываем только в той сессии, где заказ оформлен: чужой номер в адресе ничего не откроет.
if (!function_exists("AddEventHandler")) {
    return;
}

AddEventHandler("main", "OnBeforeProlog", ["GdThanks", "confirmToThanks"]);
AddEventHandler("main", "OnProlog", ["GdThanks", "addJs"]);
\Bitrix\Main\EventManager::getInstance()->addEventHandler(
    "sale",
    "OnSaleOrderSaved",
    ["GdThanks", "remember"],
);

class GdThanks
{
    const KEY = "GD_THANKS_ORDERS";

    public static function remember($event)
    {
        try {
            if (
                defined("ADMIN_SECTION") ||
                PHP_SAPI === "cli" ||
                !is_object($event) ||
                !method_exists($event, "getParameter")
            ) {
                return;
            }
            $order = $event->getParameter("ENTITY");
            if (
                $event->getParameter("IS_NEW") &&
                is_object($order) &&
                $order->getId() > 0
            ) {
                $ids =
                    isset($_SESSION[self::KEY]) &&
                    is_array($_SESSION[self::KEY])
                        ? $_SESSION[self::KEY]
                        : [];
                $ids[] = (int) $order->getId();
                $_SESSION[self::KEY] = array_slice(
                    array_values(array_unique($ids)),
                    -10,
                );
            }
        } catch (\Throwable $e) {
        }
    }

    // sale.order.ajax после оформления открывает /order/?ORDER_ID=<номер> — ведём на /thanks/.
    public static function confirmToThanks()
    {
        try {
            if (
                defined("ADMIN_SECTION") ||
                !isset($_GET["ORDER_ID"]) ||
                !is_string($_GET["ORDER_ID"])
            ) {
                return;
            }
            $path = (string) parse_url(
                isset($_SERVER["REQUEST_URI"]) ? $_SERVER["REQUEST_URI"] : "",
                PHP_URL_PATH,
            );
            if ($path !== "/order/" && $path !== "/order/index.php") {
                return;
            }
            $id = self::orderId($_GET["ORDER_ID"]);
            if ($id && self::mine($id)) {
                LocalRedirect("/thanks/?order=" . $id);
            }
        } catch (\Throwable $e) {
        }
    }

    public static function addJs()
    {
        if (!defined("ADMIN_SECTION")) {
            \Bitrix\Main\Page\Asset::getInstance()->addString(
                '<script src="/local/js/gd-thanks.js?v=1" defer></script>',
                true,
            );
            // галочка согласия в оформлении заказа
            if (\CSite::InDir("/order/")) {
                \Bitrix\Main\Page\Asset::getInstance()->addString(
                    '<script src="/local/js/gd-order-consent.js?v=1" defer></script>',
                    true,
                );
            }
        }
    }

    public static function mine($id)
    {
        return isset($_SESSION[self::KEY]) &&
            is_array($_SESSION[self::KEY]) &&
            in_array((int) $id, $_SESSION[self::KEY], true);
    }

    // Номер заказа (ACCOUNT_NUMBER — его отдают и корзина, и «1 клик») → ID.
    public static function orderId($number)
    {
        $number = trim((string) $number);
        if (
            $number === "" ||
            strlen($number) > 50 ||
            !\Bitrix\Main\Loader::includeModule("sale")
        ) {
            return 0;
        }
        $row = \Bitrix\Sale\Internals\OrderTable::getList([
            "select" => ["ID"],
            "filter" => ["=ACCOUNT_NUMBER" => $number],
            "limit" => 1,
        ])->fetch();
        return $row ? (int) $row["ID"] : 0;
    }

    // Данные для страницы «Спасибо»; null — заказ не найден или оформлен не в этой сессии.
    public static function view($number)
    {
        $id = self::orderId($number);
        if (!$id || !self::mine($id)) {
            return null;
        }
        $order = \Bitrix\Sale\Order::load($id);
        if (!$order) {
            return null;
        }
        $cur = $order->getCurrency();
        $money = function ($v) use ($cur) {
            return \CCurrencyLang::CurrencyFormat($v, $cur);
        };
        $items = [];
        foreach ($order->getBasket() as $bi) {
            $items[] = [
                "name" => (string) $bi->getField("NAME"),
                "url" => (string) $bi->getField("DETAIL_PAGE_URL"),
                "qty" => rtrim(
                    rtrim(sprintf("%.3F", $bi->getQuantity()), "0"),
                    ".",
                ),
                "measure" => (string) $bi->getField("MEASURE_NAME"),
                "sum" => $money($bi->getFinalPrice()),
            ];
        }
        $delivery = "";
        foreach ($order->getShipmentCollection() as $sh) {
            if (!$sh->isSystem()) {
                $price = $sh->getPrice();
                $delivery =
                    htmlspecialcharsbx($sh->getDeliveryName()) .
                    ($price > 0 ? " — " . $money($price) : " — бесплатно");
            }
        }
        $payment = "";
        $billUrl = "";
        foreach ($order->getPaymentCollection() as $pay) {
            $payment = (string) $pay->getPaymentSystemName();
            $ps = $pay->getPaySystem();
            // как в confirm.php заказа: ссылка на оплату у некассовых систем «в новом окне» (здесь — счёт для юрлиц)
            if (
                $ps &&
                !$pay->isPaid() &&
                $order->isAllowPay() &&
                $ps->getField("NEW_WINDOW") === "Y" &&
                $ps->getField("IS_CASH") !== "Y"
            ) {
                $billUrl =
                    "/order/payment/?ORDER_ID=" .
                    urlencode(urlencode($order->getField("ACCOUNT_NUMBER"))) .
                    "&PAYMENT_ID=" .
                    urlencode($pay->getField("ACCOUNT_NUMBER"));
            }
        }
        return [
            "number" => (string) $order->getField("ACCOUNT_NUMBER"),
            "date" => $order->getDateInsert()->format("d.m.Y H:i"),
            "items" => $items,
            "delivery" => $delivery,
            "payment" => $payment,
            "billUrl" => $billUrl,
            "total" => $money($order->getPrice()),
        ];
    }
}
