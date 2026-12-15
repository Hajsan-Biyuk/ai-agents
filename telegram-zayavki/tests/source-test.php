<?php
// Самопроверка TZ_Source и TZ_Messages без WordPress: php tests/source-test.php
define('ABSPATH', __DIR__);
function wp_parse_url($u, $c = -1) { return parse_url($u, $c); }
function wp_unslash($v) { return $v; }
function wp_strip_all_tags($v) { return strip_tags($v); }
require __DIR__ . '/../includes/class-messages.php';
require __DIR__ . '/../includes/class-source.php';

$cases = array(
	array('https://yandex.ru/', 'https://s.ru/', 'Поиск (SEO) — Яндекс'),
	array('https://www.google.com/', 'https://s.ru/a/', 'Поиск (SEO) — Google'),
	array('https://yandex.ru/maps/146/', 'https://s.ru/', 'Карты — Яндекс Карты'),
	array('', 'https://s.ru/kontakty/?yclid=1&utm_source=geoadv_maps', 'Реклама — geoadv_maps'),
	array('', 'https://s.ru/?gclid=1', 'Реклама — Google Ads'),
	array('', 'https://s.ru/?utm_source=yandex&utm_medium=cpc&utm_campaign=dom', 'Реклама — yandex, кампания: dom'),
	array('', 'https://s.ru/?utm_source=newsletter&utm_medium=email', 'Метка: newsletter / email'),
	array('', 'https://s.ru/catalogs/ekspertiza/?ysclid=mwj33', 'Поиск (SEO) — Яндекс'),
	array('https://vk.com/away.php', 'https://s.ru/', 'Соцсеть / мессенджер — vk.com'),
	array('https://mail.ru/', 'https://s.ru/', 'Переход по ссылке — mail.ru'),
	array('https://go.mail.ru/search', 'https://s.ru/', 'Поиск (SEO) — Mail.ru'),
	array('https://avito.ru/item', 'https://s.ru/', 'Переход по ссылке — avito.ru'),
	array('', 'https://s.ru/', 'Прямой заход (адрес, закладка или мессенджер без ссылки)'),
);
foreach ($cases as $c) {
	$got = TZ_Source::describe(array('r' => $c[0], 'l' => $c[1]));
	assert($got === $c[2], "{$c[0]} {$c[1]}: $got");
}

function wp_date($f) { return date($f); }
$_COOKIE = array();
assert(substr(TZ_Source::lines()[0], -3) === '-00');
$_COOKIE['tz_src'] = json_encode(array('r' => 'https://yandex.ru/', 'l' => 'https://s.ru/a/'));
$_COOKIE['tz_src_s'] = json_encode(array('r' => '', 'l' => 'https://s.ru/?yclid=1'));
assert(substr(TZ_Source::lines()[0], -3) === '-31', TZ_Source::lines()[0]);
unset($_COOKIE['tz_src_s']);
assert(substr(TZ_Source::lines()[0], -3) === '-11');
foreach (array(array('https://www.google.com/', 2), array('https://yandex.ru/maps/1', 4), array('https://vk.com/', 5), array('https://avito.ru/', 6), array('', 8)) as $c) {
	assert(TZ_Source::code(array('r' => $c[0], 'l' => 'https://s.ru/')) === $c[1], $c[0]);
}
assert(TZ_Source::code(array('r' => '', 'l' => 'https://s.ru/?utm_source=x')) === 7);
foreach (array(
	'https://xn----7sbbumahgdz5aibf1d4b3e.xn--p1ai/?utm_source=x#f' => 'https://шархинский-карьер.рф/',
	'https://www.xn--e1afmkfd.xn--p1ai/%D0%BA%D0%B0%D1%82%D0%B0%D0%BB%D0%BE%D0%B3/' => 'https://www.пример.рф/каталог/',
	'https://xn--bcher-kva.de' => 'https://bücher.de',
	'https://s.ru/a%FF/' => 'https://s.ru/a%FF/',
	'https://xn--!!.ru/' => 'https://xn--!!.ru/',
) as $in => $want) {
	assert(TZ_Messages::page_url($in) === $want, TZ_Messages::page_url($in));
}
// Заявка CF7: поля без стандартных имён — подпись по типу/placeholder, порядок формы, токен капчи скрыт.
function get_option($k, $d = false) { return $d; }
class TZ_Test_Tag {
	public $basetype; public $name; public $values; private $opts;
	public function __construct($b, $n, $o = array(), $v = array()) { $this->basetype = $b; $this->name = $n; $this->opts = $o; $this->values = $v; }
	public function has_option($o) { return in_array($o, $this->opts, true); }
}
class TZ_Test_Form {
	public function title() { return 'Запись'; }
	public function scan_form_tags() {
		return array(new TZ_Test_Tag('text', 'text-179', array('class:x', 'placeholder', 'akismet:author'), array('Ваше имя')), new TZ_Test_Tag('tel', 'tel-141', array('placeholder'), array('Номер телефона')), new TZ_Test_Tag('acceptance', 'acceptance-197'));
	}
}
$msg = TZ_Messages::cf7(new TZ_Test_Form(), array('tel-141' => '+7 978 000-00-00', 'text-179' => 'Иван', 'acceptance-197' => '1', 'g-recaptcha-response' => 'tok', 'extra' => 'x'), '');
assert(strpos($msg, "<b>Ваше имя:</b> Иван\n<b>Телефон:</b> +7 978 000-00-00\n<b>extra:</b> x") !== false, $msg);
assert(strpos($msg, 'tok') === false && strpos($msg, 'acceptance') === false, $msg);
echo "OK\n";
