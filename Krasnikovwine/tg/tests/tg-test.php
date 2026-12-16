<?php
// Самопроверка текстов для Telegram без Битрикса: php -d zend.assertions=1 tests/tg-test.php
namespace Bitrix\Main\Config {
    class Option
    {
        static function get($m, $k, $d = "")
        {
            return "x";
        }
    }
}
namespace Bitrix\Main\Web {
    class HttpClient
    {
        static $sent = [];
        function __construct($o = []) {}
        function post($url, $data)
        {
            self::$sent[] = $data["text"];
            return '{"ok":true}';
        }
        function getStatus()
        {
            return 200;
        }
    }
}
namespace Bitrix\Main {
    class Event
    {
        private $p;
        function __construct($p)
        {
            $this->p = $p;
        }
        function getParameter($k)
        {
            return $this->p[$k] ?? null;
        }
    }
    class Loader
    {
        static function includeModule($m)
        {
            return true;
        }
    }
}
namespace Bitrix\Catalog {
    class StoreTable
    {
        static function getById($id)
        {
            return new class {
                function fetch()
                {
                    return ["TITLE" => "ТЦ Лоцман"];
                }
            };
        }
    }
}
namespace {
    function AddMessage2Log($m, $c = "")
    {
        echo "LOG $m\n";
    }
    function kw_recaptcha_ok($t)
    {
        return $t === "good";
    }
    require __DIR__ . "/../bitrix/php_interface/include/kw_tg.php";
    $sent = function ($i) {
        return \Bitrix\Main\Web\HttpClient::$sent[$i] ?? null;
    };
    $_SERVER["HTTP_HOST"] = "krasnikovwine.ru";
    $_SERVER["HTTP_REFERER"] = "https://krasnikovwine.ru/catalog/vino/x/?utm_source=a#b";
    $_COOKIE = ["tz_src" => json_encode(["r" => "https://yandex.ru/", "l" => "https://krasnikovwine.ru/"])];

    // reCAPTCHA не прошла — в группу не уходит (как раньше)
    assert(KwTg::form("Заказать товар", ["u-name" => "Иван", "u-phone" => "+7 978 111-22-33", "g-recaptcha-response" => "bad"]) === false);
    assert($sent(0) === null);

    // «Заказать товар»: service → Товар, поля формы и токен reCAPTCHA не утекают
    assert(
        KwTg::form("Заказать <b>товар</b>", [
            "form-name" => "order-later",
            "action" => "send-form",
            "u-name" => "Иван <script>",
            "u-phone" => "+7 (978) 111-22-33",
            "service" => "Шато Понте-Кане 2013",
            "g-recaptcha-response" => "good",
        ]),
    );
    $t = $sent(0);
    echo $t, "\n---\n";
    assert(strpos($t, "<b>Новая заявка: Заказать товар</b>") === 0);
    assert(strpos($t, "<b>Имя:</b> Иван") !== false && strpos($t, "<script") === false);
    assert(strpos($t, "<b>Товар:</b> Шато Понте-Кане 2013") !== false);
    assert(strpos($t, "good") === false && strpos($t, "send-form") === false);
    assert(strpos($t, "<b>Страница:</b> https://krasnikovwine.ru/catalog/vino/x/") !== false && strpos($t, "utm") === false);
    assert(preg_match('/<b>Номер заявки:<\/b> \d{6}-11$/', $t));

    // Подписка из журнала: u-name — e-mail; дегустация: service → Услуга; отзыв: e-mail и сообщение
    KwTg::form("Подписка на письма Красников Вайн", [
        "form-name" => "subscribe",
        "u-name" => "a@b.ru",
        "u-phone" => "+79781112233",
        "g-recaptcha-response" => "good",
    ]);
    assert(strpos($sent(1), "<b>E-mail:</b> a@b.ru") !== false && strpos($sent(1), "Имя") === false);
    KwTg::form("Принять участие в дегустации", [
        "form-name" => "subscribe",
        "u-name" => "Ольга",
        "u-phone" => "+79781112233",
        "service" => "Бургундия",
        "g-recaptcha-response" => "good",
    ]);
    assert(strpos($sent(2), "<b>Услуга:</b> Бургундия") !== false);
    KwTg::form("Оставить отзыв", [
        "form-name" => "reviews",
        "u-name" => "Пётр",
        "u-email" => "p@q.ru",
        "u-msg" => "Отлично\n\nвсё",
        "g-recaptcha-response" => "good",
    ]);
    assert(strpos($sent(3), "<b>Сообщение:</b> Отлично всё") !== false && strpos($sent(3), "<b>E-mail:</b> p@q.ru") !== false);

    // Обратная связь /about/contacts/ (main.feedback); другие письма — мимо; ничего не возвращает
    assert(
        KwTg::onMailEvent("FEEDBACK_FORM", "s1", ["AUTHOR" => "Анна", "AUTHOR_EMAIL" => "a@a.ru", "TEXT" => "Есть ли Бароло?"]) === null,
    );
    assert(strpos($sent(4), "<b>Новая заявка: Обратная связь (Контакты)</b>") === 0 && strpos($sent(4), "Есть ли Бароло?") !== false);
    KwTg::onMailEvent("SALE_NEW_ORDER", "s1", ["ORDER_ID" => 1]);
    assert($sent(5) === null);

    // Бронь
    $prop = function ($name, $html) {
        return new class ($name, $html) {
            function __construct(public $n, public $h) {}
            function getName()
            {
                return $this->n;
            }
            function getViewHtml()
            {
                return $this->h;
            }
        };
    };
    $order = new class ($prop) {
        public $props;
        function __construct($prop)
        {
            $this->props = [$prop("Ф.И.О.", "Иван &quot;Ваня&quot;"), $prop("Телефон", "+79781112233"), $prop("Индекс", "")];
        }
        function getField($k)
        {
            return ["ACCOUNT_NUMBER" => "1131", "USER_DESCRIPTION" => "Заберу <b>вечером</b>"][$k];
        }
        function getPropertyCollection()
        {
            return $this->props;
        }
        function getShipmentCollection()
        {
            return [
                new class {
                    function isSystem()
                    {
                        return true;
                    }
                },
                new class {
                    function isSystem()
                    {
                        return false;
                    }
                    function getStoreId()
                    {
                        return 7;
                    }
                    function getDeliveryName()
                    {
                        return "Самовывоз";
                    }
                },
            ];
        }
        function getBasket()
        {
            return [
                new class {
                    function getField($k)
                    {
                        return "Бароло 2019 0,75 л";
                    }
                    function getQuantity()
                    {
                        return 2;
                    }
                    function getFinalPrice()
                    {
                        return 11980;
                    }
                },
            ];
        }
        function getPrice()
        {
            return 11980;
        }
    };
    $_SERVER["HTTP_REFERER"] = "https://krasnikovwine.ru/personal/order/make/";
    KwTg::onOrderSaved(new \Bitrix\Main\Event(["IS_NEW" => false, "ENTITY" => $order]));
    assert($sent(5) === null);
    $_SERVER["SCRIPT_NAME"] = "/bitrix/admin/1c_exchange.php";
    KwTg::onOrderSaved(new \Bitrix\Main\Event(["IS_NEW" => true, "ENTITY" => $order]));
    assert($sent(5) === null);
    $_SERVER["SCRIPT_NAME"] = "/bitrix/components/bitrix/sale.order.ajax/ajax.php";
    KwTg::onOrderSaved(new \Bitrix\Main\Event(["IS_NEW" => true, "ENTITY" => $order]));
    $t = $sent(5);
    echo $t, "\n---\n";
    assert(strpos($t, "<b>Новая бронь №1131</b>") === 0);
    assert(
        strpos($t, "<b>Ф.И.О.:</b> Иван &quot;Ваня&quot;") !== false &&
            strpos($t, "&amp;quot;") === false &&
            strpos($t, "Индекс") === false,
    );
    assert(strpos($t, "<b>Получение:</b> Самовывоз — ТЦ Лоцман") !== false);
    assert(strpos($t, "— Бароло 2019 0,75 л × 2 = 11 980,00 ₽") !== false && strpos($t, "<b>Сумма:</b> 11 980,00 ₽") !== false);
    assert(strpos($t, "<b>Комментарий:</b> Заберу вечером") !== false);
    assert(preg_match('/<b>Номер заявки:<\/b> \d{6}-11$/', $t));
    echo "OK\n";
}
