<?php
// Самопроверка источника заявок: php tests/source-test.php
require __DIR__ . '/../bitrix/php_interface/include/tz_source.php';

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
echo "OK\n";
