<?php
// Разведка (только чтение): слайдер главной ИБ 5, вызов компонента, ajax.php sendForm, md5 файлов шаблона.
CModule::IncludeModule('iblock');
echo "== IB 5 props\n";
$r = CIBlockProperty::GetList(['SORT' => 'ASC'], ['IBLOCK_ID' => 5]);
while ($p = $r->Fetch()) echo $p['ID'], ' ', $p['CODE'], ' ', $p['NAME'], ' ', $p['PROPERTY_TYPE'], ' active=', $p['ACTIVE'], "\n";
$ib = CIBlock::GetList([], ['ID' => 5, 'CHECK_PERMISSIONS' => 'N'])->Fetch();
echo 'IB: ', $ib['NAME'], ' code=', $ib['CODE'], ' type=', $ib['IBLOCK_TYPE_ID'], "\n";
echo "== IB 5 elements\n";
$r = CIBlockElement::GetList(['SORT' => 'ASC', 'ID' => 'DESC'], ['IBLOCK_ID' => 5, 'CHECK_PERMISSIONS' => 'N'], false, false, ['ID', 'NAME', 'CODE', 'ACTIVE', 'SORT', 'PREVIEW_PICTURE', 'PREVIEW_TEXT', 'ACTIVE_FROM', 'ACTIVE_TO', 'PROPERTY_LINK', 'PROPERTY_MOBILE']);
while ($e = $r->Fetch()) {
	$f = $e['PREVIEW_PICTURE'] ? CFile::GetFileArray($e['PREVIEW_PICTURE']) : null;
	echo $e['ID'], ' | ', $e['ACTIVE'], ' | sort ', $e['SORT'], ' | ', $e['NAME'], ' | code ', $e['CODE'], ' | ', $f ? $f['WIDTH'] . 'x' . $f['HEIGHT'] . ' ' . $f['SRC'] : '-', ' | link ', $e['PROPERTY_LINK_VALUE'], ' | mob ', $e['PROPERTY_MOBILE_VALUE'], ' | from ', $e['ACTIVE_FROM'], ' to ', $e['ACTIVE_TO'], ' | prev ', mb_substr($e['PREVIEW_TEXT'], 0, 60), "\n";
}
$root = $_SERVER['DOCUMENT_ROOT'];
echo "== index.php\n";
$ix = file_get_contents("$root/index.php");
$p = strpos($ix, 'fv_main_slider');
echo 'md5 ', md5($ix), "\n", $p === false ? 'no fv_main_slider' : substr($ix, max(0, $p - 200), 2500), "\n";
echo "== ajax.php\n";
$aj = file_get_contents("$root/bitrix/tools/ajax.php");
echo 'md5 ', md5($aj), ' len ', strlen($aj), "\n", $aj, "\n";
echo "== md5\n";
$t = "$root/bitrix/templates/eshop_bootstrap_v4";
foreach (['footer.php', 'header.php', 'js/common.js', 'js/app.js', 'components/bitrix/news.list/fv_main_slider/template.php', 'template_styles.css', 'styles.css'] as $f) {
	echo $f, ' ', is_file("$t/$f") ? md5_file("$t/$f") . ' ' . filesize("$t/$f") . ' ' . date('Y-m-d H:i', filemtime("$t/$f")) : 'нет', "\n";
}
echo "== css with slider-billbord\n";
foreach (array_merge(glob("$t/*.css") ?: [], glob("$t/css/*.css") ?: [], glob("$t/components/bitrix/news.list/fv_main_slider/*") ?: []) as $f) {
	$c = file_get_contents($f);
	if (strpos($c, 'slider-billbord') !== false || strpos($c, 'modal-block') !== false) echo str_replace($root, '', $f), ' ', md5($c), ' ', strlen($c), "\n";
}
