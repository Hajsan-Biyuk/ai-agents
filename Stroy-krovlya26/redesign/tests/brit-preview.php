<?php
// Локальный предпросмотр посадочной Брит: данные из установщика (как после установки), стили — с сайта + локальный sk-landing.css.
// php preview.php <setup-landing-brit.php> <landing-brit.php> <sk-landing.css> > preview.html
error_reporting(E_ALL);
define('B_PROLOG_INCLUDED', true); define('SK_V', '12'); define('SK_PATH', '/bitrix/templates/shop/sk'); define('SK_INN', '2636805780');
$_SERVER['DOCUMENT_ROOT'] = '/tmp'; $_SERVER['HTTP_HOST'] = 'stroy-krovlya26.ru';
$src = file_get_contents($argv[1]);
$cut = function ($from, $to) use ($src) { $a = strpos($src, $from); $b = strpos($src, $to, $a); return substr($src, $a, $b - $a); };
eval($cut('$T = ["ROW_COUNT"', '$ensureProps($ibId, $fields);'));
eval($cut('$lists = [', '$sec = new CIBlockSection();'));
eval($cut('$line = [', '$haveLine ='));
$pics = [15557 => '2e6/uz0f9cejer5pwbdwodm237l0rg61109q.jpg', 15559 => '0e1/bclm98jv1pe9hjq5wc912hzeaksszn5l.jpg', 15561 => '37f/k0leqrmo4r0avepnni1b7dw60lh730s3.jpg',
	15562 => '907/16xhqtxi30e5lak7qkggkjzfgkmy5x8g.jpg', 15563 => '43e/p7yt5jumbnp9s884x01mznnc6j1iv7v4.jpg', 15564 => 'ed4/gpzfe1rt0wyzm0ae537gn690jq3ib7ud.jpg', 15565 => '660/mkuyi5lzmi80n0ir522zx4sm2872ba85.jpg'];
$h = function ($s) { return htmlspecialchars($s, ENT_QUOTES); };
$P = [];
foreach ($fields as $code => $f) {
	$P[$code] = $f[1] === 'F' ? null : (is_array($f[3]) ? array_map($h, $f[3]) : $h((string) $f[3]));
}
$S = [];
foreach ($lists as $code => $l) {
	foreach ($l[1] as $r) $S[$code][] = ['name' => $h($r[0]), 'text' => nl2br($h($r[1])), 'text2' => isset($r[2]) ? nl2br($h($r[2])) : '', 'pic' => ''];
}
$L = [];
foreach ($line as $i => $r) {
	$L[] = ['id' => $i + 1, 'name' => $h($r[0]), 'text' => $h($r[1]), 'meta' => $h($r[2]), 'price' => '', 'specs' => array_map(function ($s) use ($h) { return [$h($s[0]), $h($s[1])]; }, $r[4]),
		'cta' => !empty($r[5]), 'btn' => isset($r[6]) ? $h($r[6]) : '', 'pic' => $r[3] ? 'https://stroy-krovlya26.ru/upload/iblock/' . $pics[$r[3]] : ''];
}
$O = [];
foreach (['Капремонт кровли МКД', 'Школа или детский сад', 'Жилой комплекс, фундамент'] as $n) $O[] = ['name' => $n, 'rows' => [['Где', '—'], ['Объём', '— м²'], ['Марка', '—'], ['Поставка', '—']], 'pic' => ''];
// картинки из макета (_figma/brit/web), если папка есть — как после update-landing-brit-figma.php
$W = __DIR__ . '/../_figma/brit/web/';
if (is_dir($W)) {
	$W = 'file://' . realpath($W) . '/';
	$P['HERO_IMAGE'] = ['src' => $W . 'brit-hero.jpg', 'm' => $W . 'brit-hero.jpg'];
	$P['FORM_IMAGE'] = ['src' => $W . 'brit-form.jpg', 'm' => $W . 'brit-form.jpg'];
	$st = ['step-0-c59dda.jpg', 'step-1-36b730.jpg', 'step-2-af494e.jpg', 'step-3-7c220f.jpg', 'advantage-3-28ecce.jpg', 'advantage-5-c89831.jpg'];
	$app = glob(substr($W, 7) . 'application-*.jpg'); $rea = glob(substr($W, 7) . 'reason-*.jpg'); $prod = glob(substr($W, 7) . 'product-*.jpg');
	$map = ['steps' => array_slice($st, 0, 4), 'us' => [$st[0], $st[2], $st[1], $st[4], $st[3], $st[5]], 'process' => [$st[0], $st[2], $st[1], $st[4], $st[3]],
		'why' => array_map('basename', $rea), 'types' => array_map('basename', $app)];
	foreach ($map as $sec => $fs) foreach ($fs as $i => $f) if (isset($S[$sec][$i])) $S[$sec][$i]['pic'] = $W . $f;
	foreach ($L as $i => $l) $L[$i]['pic'] = $W . basename($prod[$i]);
	foreach ([0, 2, 3] as $k => $i) $O[$k]['pic'] = $W . basename($app[$i]);
}
$FIX = ['ID' => 1, 'IBLOCK_ID' => 60, 'P' => $P, 'S' => $S, 'LINE_IBLOCK' => 61, 'LINE' => $L, 'OBJ_IBLOCK' => 62, 'OBJ' => $O, 'FORM_IBLOCK' => 63,
	'FORM_PROPS' => ['COMPANY' => 11, 'PHONE' => 12, 'REGION' => 13, 'OBJECT' => 14, 'VOLUME' => 15, 'MATERIAL' => 16, 'FILE' => 17, 'PAGE' => 18]];
class CPHPCache { function InitCache() { return true; } function GetVars() { return $GLOBALS['FIX']; } }
class App { function GetShowIncludeAreas() { return false; } function GetCurPage() { return '/gidroizolyaciya-brit/'; }
	function IncludeComponent($n, $t, $p) {
		$fp = $p['SKL_PROPS']; $arParams = $p;
		$arResult = ['PROPERTY_LIST_FULL' => [13 => ['ENUM' => [['ID' => 1, 'VALUE' => 'Ставропольский край']]], 14 => ['ENUM' => [['ID' => 2, 'VALUE' => 'Капремонт кровли МКД']]]]];
		include $GLOBALS['FORM_TPL'];
	} }
class U { function IsAdmin() { return false; } }
function bitrix_sessid_post() { return ''; }
function htmlspecialcharsbx($s) { return htmlspecialchars($s, ENT_QUOTES); }
define('POST_FORM_ACTION_URI', '#');
$FORM_TPL = $argv[4];
$APPLICATION = new App(); $GLOBALS['APPLICATION'] = $APPLICATION; $GLOBALS['USER'] = new U();
$b = 'https://stroy-krovlya26.ru/bitrix/templates/shop';
echo '<!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
foreach (['/template_styles.css', '/styles.css', '/jquery.fancybox.min.css', '/sk/css/fonts.css', '/sk/css/sk.css', '/sk/css/sk-bx.css', '/sk/css/sk-inner.css'] as $c) echo '<link rel="stylesheet" href="' . $b . $c . '">';
echo '<link rel="stylesheet" href="file://' . $argv[3] . '">';
echo '<script src="' . $b . '/js/jquery.min.js"></script><script src="' . $b . '/jquery.fancybox.min.js"></script><script src="' . $b . '/sk/js/sk.js"></script>';
echo '</head><body><div class="Holder sk-on" style="padding-top:0"><div style="height:0"></div>';
ob_start(); include $argv[2]; $html = ob_get_clean();
echo str_replace('src="/bitrix/templates/shop/js/jquery.validateform.js', 'data-src="', $html), '</div></body></html>';
