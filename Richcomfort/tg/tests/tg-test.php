<?php
// Самопроверка текста заявки без Битрикса: php -d zend.assertions=1 tests/tg-test.php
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
namespace {
    function AddMessage2Log($m, $c = "")
    {
        echo "LOG $m\n";
    }
    class Res
    {
        function __construct(public array $rows) {}
        function Fetch()
        {
            return array_shift($this->rows) ?: false;
        }
    }
    class CIBlock
    {
        static function GetByID($id)
        {
            return new Res([
                ["NAME" => $id == 155 ? "Обратный <звонок>" : "Пример формы"],
            ]);
        }
    }
    class CIBlockProperty
    {
        static function GetList($o, $f)
        {
            $p = fn($c, $n, $t = "S") => [
                "CODE" => $c,
                "NAME" => $n,
                "PROPERTY_TYPE" => $t,
            ];
            return new Res(
                $f["IBLOCK_ID"] == 155
                    ? [$p("FIO", "Ваше имя"), $p("PHONE", "Телефон")]
                    : [
                        $p("LIST", "Список", "L"),
                        $p("FILES", "Файлы", "F"),
                        $p("SESSION_ID", "SESSION_ID"),
                        $p("MESSAGE", "Текст"),
                    ],
            );
        }
    }
    class CIBlockPropertyEnum
    {
        static function GetByID($id)
        {
            return $id == 7 ? ["VALUE" => "Монтаж"] : false;
        }
    }
    require __DIR__ . "/../local/php_interface/include/richcomfort_tg.php";

    $_SERVER["HTTP_HOST"] = "richcomfort.ru";
    $_SERVER["HTTP_REFERER"] =
        "https://www.richcomfort.ru/catalog/x/?utm_source=a#b";
    $_COOKIE = [
        "tz_src" => json_encode([
            "r" => "https://yandex.ru/",
            "l" => "https://richcomfort.ru/",
        ]),
    ];
    $f = [
        "IBLOCK_ID" => 155,
        "PROPERTY_VALUES" => [
            "FIO" => "Иван <script>",
            "PHONE" => "+7 (999) 111-22-33",
            "not_send_confirm_text" => "x",
        ],
    ];
    RichcomfortTg::onFormSend($f);
    $t = \Bitrix\Main\Web\HttpClient::$sent[0];
    echo $t, "\n---\n";
    assert(strpos($t, "<b>Новая заявка: Обратный &lt;звонок&gt;</b>") === 0);
    assert(
        strpos($t, "<b>Ваше имя:</b> Иван") !== false &&
            strpos($t, "<script") === false,
    );
    assert(
        strpos($t, "<b>Телефон:</b> +7 (999) 111-22-33") !== false &&
            strpos($t, "not_send") === false,
    );
    assert(
        strpos(
            $t,
            "<b>Страница:</b> https://www.richcomfort.ru/catalog/x/\n",
        ) !== false && strpos($t, "utm") === false,
    );
    assert(preg_match('/<b>Номер заявки:<\/b> \d{6}-11$/', $t));

    $f = [
        "IBLOCK_ID" => 149,
        "PROPERTY_VALUES" => [
            "LIST" => "7",
            "FILES" => [
                ["name" => "a.pdf"],
                ["name" => "b.pdf"],
                ["name" => ""],
            ],
            "SESSION_ID" => "abc",
            "MESSAGE" => "строка\n\nвторая",
        ],
    ];
    RichcomfortTg::onFormSend($f);
    $t = \Bitrix\Main\Web\HttpClient::$sent[1];
    echo $t, "\n---\n";
    assert(strpos($t, "<b>Список:</b> Монтаж") !== false);
    assert(
        strpos($t, "<b>Файлы:</b> 2 шт.") !== false &&
            strpos($t, "abc") === false,
    );
    assert(strpos($t, "<b>Текст:</b> строка вторая") !== false);
    echo "OK\n";
}
