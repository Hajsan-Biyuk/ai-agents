<?php
// Разовый установщик НГ-слайдов главной pksmarket.ru (ИБ 4 «Главный слайдер», через run_php_once, идемпотентный):
// 1) три новых слайда из /upload/pks-ny27/ (залиты put_img.py) — все три города;
// 2) после успеха — старые 1241–1243 ACTIVE=N (не удаляются);
// 3) временная папка /upload/pks-ny27/ удаляется.
CModule::IncludeModule('iblock');
$dir = $_SERVER['DOCUMENT_ROOT'] . '/upload/pks-ny27';
$region = [768, 760, 763]; // Краснодар, Симферополь, Мариуполь — как у старых слайдов
$slides = [
	['CODE' => 'ny27-vygoda', 'NAME' => 'НГ-2027 Выгода', 'SORT' => 1, 'f' => 'pks-ny27-A-vygoda', 'BTN_TITLE' => 'Узнать цены', 'BTN_LINK' => '/catalog/'],
	['CODE' => 'ny27-dostavka', 'NAME' => 'НГ-2027 Доставка', 'SORT' => 2, 'f' => 'pks-ny27-B-dostavka', 'BTN_TITLE' => 'Рассчитать доставку', 'BTN_LINK' => '/delivery/'],
	['CODE' => 'ny27-assortiment', 'NAME' => 'НГ-2027 Ассортимент', 'SORT' => 3, 'f' => 'pks-ny27-C-assortiment', 'BTN_TITLE' => 'Выбрать материалы', 'BTN_LINK' => '/catalog/'],
];
$el = new CIBlockElement();
$ok = 0;
foreach ($slides as $s) {
	$have = CIBlockElement::GetList([], ['IBLOCK_ID' => 4, '=CODE' => $s['CODE']], false, false, ['ID'])->Fetch();
	if ($have) {
		echo $s['CODE'], ' exists ID ', $have['ID'], "\n";
		$ok++;
		continue;
	}
	$desk = "$dir/{$s['f']}-desktop-final.png";
	$mob = "$dir/{$s['f']}-mobile-final.png";
	if (!is_file($desk) || !is_file($mob)) {
		echo $s['CODE'], " FAIL: нет файлов в $dir\n";
		continue;
	}
	$id = $el->Add([
		'IBLOCK_ID' => 4,
		'NAME' => $s['NAME'],
		'CODE' => $s['CODE'],
		'SORT' => $s['SORT'],
		'ACTIVE' => 'Y',
		'PROPERTY_VALUES' => [
			'IMG' => CFile::MakeFileArray($desk),
			'IMG_MOB' => CFile::MakeFileArray($mob),
			'BTN_TITLE' => $s['BTN_TITLE'],
			'BTN_LINK' => $s['BTN_LINK'],
			'REGION' => $region,
		],
	]);
	if ($id) {
		echo $s['CODE'], " created ID $id\n";
		$ok++;
	} else {
		echo $s['CODE'], ' FAIL ', $el->LAST_ERROR, "\n";
	}
}

if ($ok === count($slides)) {
	foreach ([1241, 1242, 1243] as $old) {
		$cur = CIBlockElement::GetList([], ['IBLOCK_ID' => 4, 'ID' => $old], false, false, ['ID', 'ACTIVE'])->Fetch();
		if ($cur && $cur['ACTIVE'] === 'Y') echo "old $old -> N: ", $el->Update($old, ['ACTIVE' => 'N']) ? 'ok' : 'FAIL ' . $el->LAST_ERROR, "\n";
		else echo "old $old already ", $cur ? $cur['ACTIVE'] : 'missing', "\n";
	}
	foreach (glob("$dir/*.png") ?: [] as $f) unlink($f);
	if (is_dir($dir)) rmdir($dir);
	echo 'tmp dir removed: ', is_dir($dir) ? 'NO' : 'yes', "\n";
} else {
	echo "старые слайды НЕ тронуты: создано $ok из ", count($slides), "\n";
}
CIBlock::clearIblockTagCache(4);

// Итог: активные слайды
$r = CIBlockElement::GetList(['SORT' => 'ASC', 'ID' => 'ASC'], ['IBLOCK_ID' => 4, 'ACTIVE' => 'Y'], false, false, ['ID', 'IBLOCK_ID', 'NAME', 'SORT']);
while ($o = $r->GetNextElement(true, false)) {
	$f = $o->GetFields();
	$p = $o->GetProperties();
	$img = CFile::GetFileArray($p['IMG']['VALUE']);
	$imgM = CFile::GetFileArray($p['IMG_MOB']['VALUE']);
	echo 'ACTIVE ', $f['ID'], ' sort=', $f['SORT'], ' "', $f['NAME'], '" IMG=', $img['SRC'], ' ', $img['WIDTH'], 'x', $img['HEIGHT'], ' IMG_MOB=', $imgM['SRC'], ' ', $imgM['WIDTH'], 'x', $imgM['HEIGHT'], ' btn="', $p['BTN_TITLE']['VALUE'], '" ', $p['BTN_LINK']['VALUE'], ' region=', implode(',', (array)$p['REGION']['VALUE']), "\n";
}
