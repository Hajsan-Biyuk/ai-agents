<?php
// Самопроверка текста заявки без Битрикса: php -d zend.assertions=1 tests/tg-test.php
namespace Bitrix\Main\Config { class Option { static function get($m, $k, $d = '') { return 'x'; } } }
namespace Bitrix\Main\Web {
    class HttpClient {
        static $sent = [];
        function __construct($o = []) {}
        function post($url, $data) { self::$sent[] = $data['text']; return '{"ok":true}'; }
        function getStatus() { return 200; }
    }
}
namespace {
    function AddMessage2Log($m, $c = '') { echo "LOG $m\n"; }
    require __DIR__ . '/../local/php_interface/include/micoola_tg.php';
    $_SERVER['HTTP_HOST'] = 'www.micoola.ru';
    $_SERVER['HTTP_REFERER'] = 'https://micoola.ru/catalog/x/?utm_source=a#b';
    $_COOKIE = ['tz_src' => json_encode(['r' => 'https://yandex.ru/', 'l' => 'https://micoola.ru/'])];
    assert(MicoolaTg::form('Форма <b>обратной</b> связи', ['usr-name' => 'Иван <script>', 'usr-tel' => '+7 (999) 111-22-33', 'usr-msg' => "a\n\nb", 'soglasie' => 'Да'], 2));
    $t = \Bitrix\Main\Web\HttpClient::$sent[0];
    echo $t, "\n---\n";
    assert(strpos($t, '<b>Новая заявка: Форма обратной связи</b>') === 0);
    assert(strpos($t, '<b>Имя:</b> Иван') !== false && strpos($t, '<script') === false);
    assert(strpos($t, '<b>Сообщение:</b> a b') !== false && strpos($t, 'soglasie') === false && strpos($t, 'Да') === false);
    assert(strpos($t, '<b>Страница:</b> https://micoola.ru/catalog/x/') !== false && strpos($t, 'utm') === false);
    assert(preg_match('/<b>Номер заявки:<\/b> \d{6}-11$/', $t));
    assert(strpos($t, 'Файлы:</b> 2') !== false);
    MicoolaTg::form('Добавить компанию', ['usr-name' => 'ООО Ромашка', 'usr-inn' => '2369001128']);
    assert(strpos(\Bitrix\Main\Web\HttpClient::$sent[1], '<b>Компания:</b> ООО Ромашка') !== false);
    echo "OK\n";
}
