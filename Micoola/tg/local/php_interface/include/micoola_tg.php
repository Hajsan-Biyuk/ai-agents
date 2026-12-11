<?php
/**
 * Заявки и заказы micoola.ru → Telegram (группа «Заявки/ВЕККО CC»).
 * Источник — только шифром «Номер заявки: ДДЧЧММ-XY» (правило tg-zayavki-istochnik.md).
 * Токен и чат — b_option, модуль micoola.tg: tg_token, tg_chat. Подключается из init.php.
 */

require_once __DIR__ . "/tz_source.php";

class MicoolaTg
{
    // Поле формы → подпись. usr-name у форм с ИНН — название компании.
    const LABELS = [
        "usr-fio" => "Имя",
        "usr-name" => "Имя",
        "uname" => "Имя",
        "usr-company" => "Компания",
        "usr-tel" => "Телефон",
        "usr-phone" => "Телефон",
        "phone" => "Телефон",
        "usr-mail" => "E-mail",
        "uemail" => "E-mail",
        "email" => "E-mail",
        "usr-inn" => "ИНН",
        "usr-kpp" => "КПП",
        "usr-msg" => "Сообщение",
        "umsg" => "Сообщение",
    ];

    /** Заявка с формы .js-form (ajax.php → sendForm). */
    public static function form($title, array $param, $files = 0)
    {
        $lines = ["<b>Новая заявка: " . self::e(self::clean($title, 100) ?: "Заявка с сайта") . "</b>"];
        foreach (self::LABELS as $key => $label) {
            $v = isset($param[$key]) && is_string($param[$key]) ? self::clean($param[$key], $label === "Сообщение" ? 2000 : 200) : "";
            if ($key === "usr-name" && isset($param["usr-inn"])) {
                $label = "Компания";
            }
            if ($v !== "") {
                $lines[] = "<b>" . $label . ":</b> " . self::e($v);
            }
        }
        if ($files > 0) {
            $lines[] = "<b>Файлы:</b> " . (int) $files . " шт. — во вложении письма";
        }
        return self::send(array_merge($lines, self::tail()));
    }

    /** OnSaleOrderSaved: новый заказ с сайта (корзина, «Купить в 1 клик», оформление). */
    public static function onOrderSaved(\Bitrix\Main\Event $event)
    {
        try {
            if (!$event->getParameter("IS_NEW") || defined("ADMIN_SECTION") || PHP_SAPI === "cli") {
                return;
            }
            $order = $event->getParameter("ENTITY");
            $action = isset($_REQUEST["action"]) ? $_REQUEST["action"] : "";
            $kind = $action === "buy-click" ? "Купить в 1 клик" : ($action === "create-order" ? "заказ из корзины" : "оформление заказа");

            $lines = ["<b>Новый заказ №" . self::e($order->getField("ACCOUNT_NUMBER")) . "</b> (" . $kind . ")"];
            foreach ($order->getPropertyCollection() as $prop) {
                $code = $prop->getField("CODE");
                $v = self::clean(strip_tags(str_replace("<br>", ", ", (string) $prop->getViewHtml())), 500);
                // SUPPLIER — GUID ТК для 1С; ADDRESS у «в 1 клик» повторяет имя/телефон/ИНН.
                if ($v === "" || $code === "SUPPLIER" || ($code === "ADDRESS" && strpos($v, "Быстрый заказ:") === 0)) {
                    continue;
                }
                $lines[] = "<b>" . self::e($prop->getName()) . ":</b> " . self::e($v);
            }
            $lines[] = "<b>Товары:</b>";
            $n = 0;
            foreach ($order->getBasket() as $item) {
                if (++$n > 30) {
                    $lines[] = "… ещё позиций: " . (count($order->getBasket()) - 30);
                    break;
                }
                $lines[] =
                    "— " .
                    self::e(self::clean($item->getField("NAME"), 200)) .
                    " × " .
                    (float) $item->getQuantity() .
                    " = " .
                    self::money($item->getFinalPrice());
            }
            $lines[] = "<b>Сумма:</b> " . self::money($order->getPrice());
            $comment = self::clean((string) $order->getField("USER_DESCRIPTION"), 1000);
            if ($comment !== "") {
                $lines[] = "<b>Комментарий:</b> " . self::e($comment);
            }
            self::send(array_merge($lines, self::tail()));
        } catch (\Throwable $e) {
            // Заказ уже сохранён — Telegram не должен его ломать.
            AddMessage2Log("micoola.tg order: " . $e->getMessage(), "micoola.tg");
        }
    }

    /** Страница (с которой отправили, без ?query) и шифр источника. */
    private static function tail()
    {
        $lines = [];
        $ref = isset($_SERVER["HTTP_REFERER"]) ? (string) $_SERVER["HTTP_REFERER"] : "";
        if (
            $ref !== "" &&
            preg_replace("/^www\./", "", (string) parse_url($ref, PHP_URL_HOST)) ===
                preg_replace("/^www\./", "", (string) $_SERVER["HTTP_HOST"])
        ) {
            $lines[] = "<b>Страница:</b> " . self::e(TZ_Messages::page_url($ref));
        }
        return array_merge($lines, TZ_Source::lines());
    }

    private static function send(array $lines)
    {
        $token = \Bitrix\Main\Config\Option::get("micoola.tg", "tg_token", "");
        $chat = \Bitrix\Main\Config\Option::get("micoola.tg", "tg_chat", "");
        if ($token === "" || $chat === "") {
            return false;
        }
        $http = new \Bitrix\Main\Web\HttpClient(["socketTimeout" => 5, "streamTimeout" => 5]);
        $res = json_decode(
            (string) $http->post("https://api.telegram.org/bot" . $token . "/sendMessage", [
                "chat_id" => $chat,
                "text" => mb_substr(implode("\n", $lines), 0, 4000),
                "parse_mode" => "HTML",
                "disable_web_page_preview" => "true",
            ]),
            true,
        );
        if (empty($res["ok"])) {
            AddMessage2Log("Telegram: " . (isset($res["description"]) ? $res["description"] : $http->getStatus()), "micoola.tg");
            return false;
        }
        return true;
    }

    private static function clean($v, $len)
    {
        return mb_substr(trim(preg_replace("/\s+/u", " ", strip_tags((string) $v))), 0, $len);
    }

    private static function e($s)
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, "UTF-8");
    }

    private static function money($v)
    {
        return number_format((float) $v, 2, ",", " ") . " ₽";
    }
}
