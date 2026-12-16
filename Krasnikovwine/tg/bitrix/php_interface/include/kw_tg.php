<?php
/**
 * Заявки, брони и обратная связь krasnikovwine.ru → Telegram (группа «красников заявки»).
 * Источник — только шифром «Номер заявки: ДДЧЧММ-XY» (правило tg-zayavki-istochnik.md).
 * Токен и чат — b_option, модуль krasnikov.tg: tg_token, tg_chat. Подключается из /bitrix/php_interface/init.php.
 */

require_once __DIR__ . "/tz_source.php";

class KwTg
{
    const LABELS = [
        "u-name" => "Имя",
        "u-phone" => "Телефон",
        "u-email" => "E-mail",
        "service" => "Услуга",
        "u-msg" => "Сообщение",
    ];

    /** Заявка с формы .js-form (/bitrix/tools/ajax.php → sendForm), $param — поля формы. */
    public static function form($title, array $param)
    {
        try {
            // Как в прежнем kw-telegram-lead.php: не прошёл reCAPTCHA — только письмо, в группу не шлём (спам).
            if (!function_exists("kw_recaptcha_ok")) {
                require_once $_SERVER["DOCUMENT_ROOT"] . "/include/kw-recaptcha.php";
            }
            if (!kw_recaptcha_ok(isset($param["g-recaptcha-response"]) ? $param["g-recaptcha-response"] : "")) {
                return false;
            }
            return self::lead($title, $param);
        } catch (\Throwable $e) {
            AddMessage2Log("krasnikov.tg form: " . $e->getMessage(), "krasnikov.tg");
            return false;
        }
    }

    /** OnBeforeEventAdd: форма обратной связи /about/contacts/ (bitrix:main.feedback, своя капча). Ничего не возвращать — false отменит письмо. */
    public static function onMailEvent($event, $lid, $fields)
    {
        try {
            if ($event === "FEEDBACK_FORM" && is_array($fields)) {
                self::lead("Обратная связь (Контакты)", [
                    "u-name" => isset($fields["AUTHOR"]) ? $fields["AUTHOR"] : "",
                    "u-email" => isset($fields["AUTHOR_EMAIL"]) ? $fields["AUTHOR_EMAIL"] : "",
                    "u-msg" => isset($fields["TEXT"]) ? $fields["TEXT"] : "",
                ]);
            }
        } catch (\Throwable $e) {
            AddMessage2Log("krasnikov.tg feedback: " . $e->getMessage(), "krasnikov.tg");
        }
    }

    /** OnSaleOrderSaved: новая бронь (заказ из корзины, /personal/order/make/). */
    public static function onOrderSaved(\Bitrix\Main\Event $event)
    {
        try {
            // Админка и обмен с 1С (/bitrix/admin/1c_exchange.php) — не заявки с сайта.
            $script = isset($_SERVER["SCRIPT_NAME"]) ? (string) $_SERVER["SCRIPT_NAME"] : "";
            if (!$event->getParameter("IS_NEW") || defined("ADMIN_SECTION") || strpos($script, "/bitrix/admin/") === 0) {
                return;
            }
            $order = $event->getParameter("ENTITY");

            $lines = ["<b>Новая бронь №" . self::e($order->getField("ACCOUNT_NUMBER")) . "</b>"];
            foreach ($order->getPropertyCollection() as $prop) {
                $v = self::clean(html_entity_decode(str_replace("<br>", ", ", (string) $prop->getViewHtml()), ENT_QUOTES, "UTF-8"), 500);
                if ($v !== "") {
                    $lines[] = "<b>" . self::e($prop->getName()) . ":</b> " . self::e($v);
                }
            }
            foreach ($order->getShipmentCollection() as $shipment) {
                if ($shipment->isSystem()) {
                    continue;
                }
                $store =
                    $shipment->getStoreId() > 0 && \Bitrix\Main\Loader::includeModule("catalog")
                        ? \Bitrix\Catalog\StoreTable::getById($shipment->getStoreId())->fetch()
                        : false;
                $lines[] =
                    "<b>Получение:</b> " .
                    self::e(self::clean($shipment->getDeliveryName() . ($store ? " — " . $store["TITLE"] : ""), 300));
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
            // Бронь уже сохранена — Telegram не должен её ломать.
            AddMessage2Log("krasnikov.tg order: " . $e->getMessage(), "krasnikov.tg");
        }
    }

    private static function lead($title, array $param)
    {
        $lines = ["<b>Новая заявка: " . self::e(self::clean($title, 100) ?: "Заявка с сайта") . "</b>"];
        foreach (self::LABELS as $key => $label) {
            $v = isset($param[$key]) && is_string($param[$key]) ? self::clean($param[$key], $key === "u-msg" ? 2000 : 300) : "";
            if ($v === "") {
                continue;
            }
            if ($key === "service" && isset($param["form-name"]) && $param["form-name"] === "order-later") {
                $label = "Товар";
            }
            // В подписке из журнала поле u-name — это e-mail.
            if ($key === "u-name" && filter_var($v, FILTER_VALIDATE_EMAIL)) {
                $label = "E-mail";
            }
            $lines[] = "<b>" . $label . ":</b> " . self::e($v);
        }
        return self::send(array_merge($lines, self::tail()));
    }

    /** Страница (с которой отправили, без ?query) и шифр источника. */
    private static function tail()
    {
        $lines = [];
        $ref = isset($_SERVER["HTTP_REFERER"]) ? (string) $_SERVER["HTTP_REFERER"] : "";
        $host = isset($_SERVER["HTTP_HOST"]) ? (string) $_SERVER["HTTP_HOST"] : "";
        if ($ref !== "" && preg_replace("/^www\./", "", (string) parse_url($ref, PHP_URL_HOST)) === preg_replace("/^www\./", "", $host)) {
            $lines[] = "<b>Страница:</b> " . self::e(TZ_Messages::page_url($ref));
        }
        return array_merge($lines, TZ_Source::lines());
    }

    private static function send(array $lines)
    {
        $token = \Bitrix\Main\Config\Option::get("krasnikov.tg", "tg_token", "");
        $chat = \Bitrix\Main\Config\Option::get("krasnikov.tg", "tg_chat", "");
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
            // /log.txt открыт из веба — только текст ошибки, без данных клиента.
            AddMessage2Log("Telegram: " . (isset($res["description"]) ? $res["description"] : $http->getStatus()), "krasnikov.tg");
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
