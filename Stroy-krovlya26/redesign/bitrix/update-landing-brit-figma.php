<?php
// Разовое обновление посадочной /gidroizolyaciya-brit/ под макет Figma 182:103 (tools/run_php_once.py, ядро подключено).
// Собирает tests/build-brit-figma.py: подставляет base64(JSON) в $DATA — картинки из _figma/brit/web, задачи, тексты.
// Повторный запуск безопасен: картинки заменяются теми же (старый файл Битрикс удаляет), тексты перезаписываются теми же.
CModule::IncludeModule("iblock");
$DATA = json_decode(base64_decode("__DATA__"), true);
$ibId = function ($code) {
	$ib = CIBlock::GetList([], ["CODE" => $code, "CHECK_PERMISSIONS" => "N"])->Fetch();
	return $ib ? (int) $ib["ID"] : 0;
};
$IB = $ibId("landing-brit");
$LINE = $ibId("landing-brit-line");
$OBJ = $ibId("landing-brit-objects");
$root = $IB
	? CIBlockElement::GetList(["SORT" => "ASC", "ID" => "ASC"], ["IBLOCK_ID" => $IB, "SECTION_ID" => 0], false, ["nTopCount" => 1], ["ID"])->Fetch()
	: false;
if (!$IB || !$LINE || !$OBJ || !$root || !is_array($DATA)) {
	echo "NO IBLOCKS OR DATA\n";
	return;
}
$ROOT = (int) $root["ID"];

$tmp = $_SERVER["DOCUMENT_ROOT"] . "/upload/tmp/sklb_" . bin2hex(random_bytes(4));
CheckDirPath($tmp . "/");
$file = function ($k) use ($DATA, $tmp) {
	$p = $tmp . "/" . basename($k);
	if (!is_file($p)) {
		file_put_contents($p, base64_decode($DATA["files"][$k]));
	}
	return CFile::MakeFileArray($p);
};
// N-й активный элемент раздела (порядок как на странице: SORT, ID)
$nth = function ($filter, $i) {
	$rs = CIBlockElement::GetList(["SORT" => "ASC", "ID" => "ASC"], $filter + ["ACTIVE" => "Y"], false, false, ["ID"]);
	$n = 0;
	while ($e = $rs->Fetch()) {
		if ($n++ === $i) {
			return (int) $e["ID"];
		}
	}
	return 0;
};
$secEl = function ($code, $i) use ($IB, $nth) {
	$s = CIBlockSection::GetList([], ["IBLOCK_ID" => $IB, "CODE" => $code], false, ["ID"])->Fetch();
	return $s ? $nth(["IBLOCK_ID" => $IB, "SECTION_ID" => $s["ID"]], $i) : 0;
};
$lineEl = function ($name) use ($LINE) {
	$e = CIBlockElement::GetList([], ["IBLOCK_ID" => $LINE, "=NAME" => $name], false, false, ["ID"])->Fetch();
	return $e ? (int) $e["ID"] : 0;
};
$el = new CIBlockElement();
$upd = function ($id, array $f, $what) use ($el) {
	echo $what . ": " . ($id && $el->Update($id, $f) ? "ok" : "FAIL " . ($id ? $el->LAST_ERROR : "нет элемента")) . "\n";
};

foreach ($DATA["tasks"] as $t) {
	[$kind, $a, $b, $k] = $t;
	if ($kind === "prop") {
		CIBlockElement::SetPropertyValuesEx($ROOT, $IB, [$a => ["VALUE" => $file($k)]]);
		echo "prop $a: set\n";
	} elseif ($kind === "sec") {
		$upd($secEl($a, $b), ["PREVIEW_PICTURE" => $file($k)], "pic $a/$b");
	} elseif ($kind === "line") {
		$upd($lineEl($a), ["PREVIEW_PICTURE" => $file($k)], "pic line $a");
	} elseif ($kind === "obj") {
		$upd($nth(["IBLOCK_ID" => $OBJ], $b), ["PREVIEW_PICTURE" => $file($k)], "pic obj $b");
	}
}
foreach (glob($tmp . "/*") as $f) {
	unlink($f);
}
rmdir($tmp);

if (!empty($DATA["texts"])) {
	$T = $DATA["texts"];
	CIBlockElement::SetPropertyValuesEx($ROOT, $IB, ["HERO_BADGE" => $T["badge"], "HERO_LIST" => $T["hero_list"]]);
	echo "hero badge/list: set\n";
	$upd($secEl("steps", 2), ["PREVIEW_TEXT" => $T["step3"], "PREVIEW_TEXT_TYPE" => "text"], "steps/2 text");
	$upd($secEl("types", 3), ["NAME" => $T["types4"]], "types/3 name");
	$upd($secEl("stats", 2), ["PREVIEW_TEXT" => $T["stats3"], "PREVIEW_TEXT_TYPE" => "text"], "stats/2 text");
	$upd($secEl("us", 4), ["PREVIEW_TEXT" => $T["us5"], "PREVIEW_TEXT_TYPE" => "text"], "us/4 text");
	foreach ($T["faq"] as $i => $a) {
		$upd($secEl("faq", $i), ["PREVIEW_TEXT" => $a, "PREVIEW_TEXT_TYPE" => "text"], "faq/$i");
	}
	$spec = $lineEl("Спецмарки");
	$upd($spec, ["PREVIEW_TEXT" => $T["spec"], "PREVIEW_TEXT_TYPE" => "text"], "Спецмарки text");
	if ($spec) {
		CIBlockElement::SetPropertyValuesEx($spec, $LINE, ["META" => ""]);
		echo "Спецмарки meta: cleared\n";
	}
	// фон блока «Замена в смете» по макету не нужен — пустое поле убрать, чтобы не путало в админке
	$p = CIBlockProperty::GetList([], ["IBLOCK_ID" => $IB, "CODE" => "REPLACE_IMAGE"])->Fetch();
	if ($p) {
		$v = CIBlockElement::GetProperty($IB, $ROOT, "sort", "asc", ["CODE" => "REPLACE_IMAGE"])->Fetch();
		echo "REPLACE_IMAGE: " . (empty($v["VALUE"]) ? (CIBlockProperty::Delete($p["ID"]) ? "deleted" : "FAIL") : "есть файл, оставлено") . "\n";
	}
}
echo "done\n";
