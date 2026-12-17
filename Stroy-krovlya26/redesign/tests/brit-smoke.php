<?php
// Смоук-тест разметки sk/landing-brit.php на заглушках Битрикса. Запуск: php brit-smoke.php <landing-brit.php>; ADMIN=1 — проверка ссылок ✎.
// Смоук-тест разметки landing-brit.php на заглушках Битрикса: данные как после установщика, вывод без PHP-предупреждений.
error_reporting(E_ALL);
set_error_handler(function ($no, $str, $file, $line) { fwrite(STDERR, "PHP: $str @ " . basename($file) . ":$line\n"); $GLOBALS['ERR']++; return true; });
$ERR = 0;
define('B_PROLOG_INCLUDED', true); define('SK_V', '12'); define('SK_PATH', '/bitrix/templates/shop/sk'); define('SK_INN', '2636805780');
$_SERVER['DOCUMENT_ROOT'] = '/tmp'; $_SERVER['HTTP_HOST'] = 'stroy-krovlya26.ru';
class CPHPCache { function InitCache() { return true; } function GetVars() { return $GLOBALS['FIX']; } }
class App { public $calls = []; function GetShowIncludeAreas() { return true; } function GetCurPage() { return '/gidroizolyaciya-brit/'; }
	function IncludeComponent($n, $t, $p) { $this->calls[] = [$n, $t, $p]; echo "[[FORM $t]]"; } }
class U { function IsAdmin() { return $GLOBALS['ADMIN']; } }
$APPLICATION = new App(); $GLOBALS['APPLICATION'] = $APPLICATION; $GLOBALS['USER'] = new U();
$S = function ($rows, $two = false) { return array_map(function ($r) use ($two) { return ['name' => $r[0], 'text' => $r[1], 'text2' => $two && isset($r[2]) ? $r[2] : '', 'pic' => '']; }, $rows); };
$FIX = [
	'ID' => 17400, 'IBLOCK_ID' => 60,
	'P' => ['HERO_BADGE' => 'Производство &laquo;ГПН&raquo;', 'HERO_TITLE' => 'Битумная рулонная гидроизоляция Брит', 'HERO_SUBTITLE' => 'Подберём', 'HERO_TEXT' => 'Текст',
		'HERO_LIST' => ['Раз', '✓ Два'], 'HERO_IMAGE' => null, 'CARD1_TITLE' => 'Смета?', 'CARD1_LABEL' => 'Подрядчикам', 'CARD1_TEXT' => 't', 'CARD1_BTN' => 'Как', 'CARD1_LINK' => '#sklb-replace',
		'CARD2_TITLE' => 'Проект?', 'CARD2_BTN' => 'Для', 'CARD2_LINK' => '', 'REPLACE_TITLE' => 'В смете', 'REPLACE_IMAGE' => ['src' => '/r.webp', 'm' => '/r-m.webp'], 'CMP_TITLE' => 'Пример', 'CMP_NOTE' => 'Данные',
		'LINE_NOTE' => 'Значения', 'FORM_TITLE' => 'Отправьте', 'FORM_LIST' => ['a'], 'FORM_IMAGE' => null, 'PROCESS_TITLE' => 'Как'],
	'S' => ['stats' => $S([['16 лет', 'поставляем']]), 'steps' => $S([['A', 'a'], ['B', 'b']]), 'compare' => $S([['Основа', 'Полиэстер'], ['Масса', '4,8', 'есть']], true),
		'why' => $S([['W', 'w']]), 'types' => $S([['T', 't']]), 'us' => $S([['U', 'u']]), 'process' => $S([['P', 'p']]), 'faq' => $S([['Q?', 'A']])],
	'LINE_IBLOCK' => 61, 'LINE' => [
		['id' => 1, 'name' => 'Брит Премиум', 'text' => 'д', 'meta' => 'Полиэстер · 4,0–4,2 мм', 'price' => '', 'specs' => [['Основа', 'полиэстер']], 'cta' => false, 'btn' => '', 'pic' => '/p.jpg'],
		['id' => 2, 'name' => 'Брит Адгезив', 'text' => 'д', 'meta' => '', 'price' => '', 'specs' => [], 'cta' => false, 'btn' => '', 'pic' => ''],
		['id' => 3, 'name' => 'Спецмарки', 'text' => 'д', 'meta' => 'АПП', 'price' => 'от 1 ₽', 'specs' => [], 'cta' => true, 'btn' => 'Подобрать спецмарку', 'pic' => '']],
	'OBJ_IBLOCK' => 62, 'OBJ' => [['name' => 'Капремонт', 'rows' => [['Где', '—'], ['Объём', '— м²']], 'pic' => ''], ['name' => 'Школа', 'rows' => [['Где', 'Ставрополь']], 'pic' => '/o.webp']],
	'FORM_IBLOCK' => 63, 'FORM_PROPS' => ['COMPANY' => 1, 'PHONE' => 2, 'REGION' => 3, 'OBJECT' => 4, 'VOLUME' => 5, 'MATERIAL' => 6, 'FILE' => 7, 'PAGE' => 8],
];
$ADMIN = getenv('ADMIN') === '1';
ob_start();
include $argv[1];
$html = ob_get_clean();
file_put_contents('' . sys_get_temp_dir() . '/brit-out-' . ($ADMIN ? 'admin' : 'guest') . '.html', $html);
if ($ADMIN) { echo substr_count($html, '✎') === 3 ? "ADMIN OK\n" : "FAIL admin ✎ x" . substr_count($html, '✎') . "\n"; exit(0); }
$must = ['<h1 class="skl-hero__title">' => 1, 'id="sklb-replace"' => 1, 'id="sklb-types"' => 1, 'id="sklb-line"' => 1, 'id="skl-calc"' => 1,
	'data-src="#sklb-spec-1"' => 1, 'id="sklb-spec-1"' => 1, 'id="sklb-spec-2"' => 0, 'id="sklb-spec-3"' => 0, 'class="sklb-wide"' => 1, 'id="sklb-obj"' => 1, 'class="sklb-steps' => 2, '<dt>Объём</dt><dd>— м²</dd>' => 1, 'Запросить характеристики' => 1,
	'Подобрать спецмарку' => 1, 'заполним по вашей смете' => 1, '>есть<' => 1, 'sklb-plain' => 2, 'skl-bg' => 0, '[[FORM skl_brit]]' => 1, 'Цена по запросу' => 2, 'от 1 ₽' => 1, '✎' => 0, '<h1' => 1];
foreach ($must as $needle => $n) {
	$c = substr_count($html, $needle);
	if ($c !== $n) { fwrite(STDERR, "FAIL guest: «{$needle}» x$c, ждали $n\n"); $ERR++; }
}
$p = $APPLICATION->calls[0][2];
if ($p['PROPERTY_CODES_REQUIRED'] !== ['NAME', 2] || $p['IBLOCK_ID'] !== 63) { fwrite(STDERR, "FAIL form params\n"); $ERR++; }
echo $ERR ? "ERRORS: $ERR\n" : "SMOKE OK\n";
exit($ERR ? 1 : 0);
