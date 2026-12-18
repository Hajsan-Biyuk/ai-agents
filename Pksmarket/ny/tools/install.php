<?php
// Разовый установщик новогоднего оформления pksmarket.ru (через run_php_once, идемпотентный):
// 1) галочка UF_NEW_YEAR в «Настройках сайта» (askaron.settings), по умолчанию выключена;
// 2) картинки веток и гирлянды в /local/templates/pks/img/ny/ — копия с profintellect.ru, сверка sha256.

$have = CUserTypeEntity::GetList([], ['ENTITY_ID' => 'ASKARON_SETTINGS', 'FIELD_NAME' => 'UF_NEW_YEAR'])->Fetch();
if ($have) {
	echo 'field exists ID ', $have['ID'], "\n";
} else {
	$label = ['ru' => 'Новогоднее оформление сайта', 'en' => 'New Year design'];
	$id = (new CUserTypeEntity())->Add([
		'ENTITY_ID' => 'ASKARON_SETTINGS',
		'FIELD_NAME' => 'UF_NEW_YEAR',
		'USER_TYPE_ID' => 'boolean',
		'SORT' => 1,
		'MULTIPLE' => 'N',
		'MANDATORY' => 'N',
		'SHOW_FILTER' => 'N',
		'SHOW_IN_LIST' => 'Y',
		'EDIT_IN_LIST' => 'Y',
		'SETTINGS' => ['DEFAULT_VALUE' => 0, 'DISPLAY' => 'CHECKBOX', 'LABEL_CHECKBOX' => 'Включить (шапочка на логотипе, ветки под шапкой, гирлянда над подвалом)'],
		'EDIT_FORM_LABEL' => $label,
		'LIST_COLUMN_LABEL' => $label,
		'LIST_FILTER_LABEL' => $label,
		'HELP_MESSAGE' => ['ru' => 'Действует сразу на всех городах.'],
	]);
	$e = $GLOBALS['APPLICATION']->GetException();
	echo $id ? "field created ID $id\n" : 'field ERROR ' . ($e ? $e->GetString() : '') . "\n";
}
if (class_exists('CAskaronSettings')) CAskaronSettings::ClearCache();
echo 'UF_NEW_YEAR=', var_export(COption::GetOptionString('askaron.settings', 'UF_NEW_YEAR'), true), "\n";

$dir = $_SERVER['DOCUMENT_ROOT'] . '/local/templates/pks/img/ny';
if (!is_dir($dir)) mkdir($dir, 0755, true);
$files = [
	'ng-corner.webp' => '1d788479a17154467dc9097272185e96f7d44cff34d169dff44450038f428d31',
	'ng-branch.webp' => 'cab1ed20c0c063f4acb400515e243579308f20e04e87b65e558e625149a35bf2',
	'ng-garland.webp' => '5d3b5727426d8566e45d156c143cba24a2c22d46ab65468ce19e14b115a79237',
];
foreach ($files as $name => $sha) {
	$path = "$dir/$name";
	if (is_file($path) && hash_file('sha256', $path) === $sha) {
		echo "$name ok (already)\n";
		continue;
	}
	$ch = curl_init('https://profintellect.ru/img/winter/' . $name);
	curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_FOLLOWLOCATION => false]);
	$body = curl_exec($ch);
	$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
	curl_close($ch);
	if ($code !== 200 || !is_string($body) || hash('sha256', $body) !== $sha) {
		echo "$name FAIL http=$code len=", is_string($body) ? strlen($body) : 0, "\n";
		continue;
	}
	file_put_contents($path, $body);
	echo "$name saved ", filesize($path), "\n";
}
