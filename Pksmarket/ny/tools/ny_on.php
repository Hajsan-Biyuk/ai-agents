<?php
// Включить новогоднее оформление (UF_NEW_YEAR=1) и убедиться, что остальные «Настройки сайта» не изменились.
CModule::IncludeModule('askaron.settings');
$dump = function () {
	$out = [];
	$r = CUserTypeEntity::GetList(['SORT' => 'ASC'], ['ENTITY_ID' => 'ASKARON_SETTINGS']);
	while ($f = $r->Fetch()) $out[$f['FIELD_NAME']] = COption::GetOptionString('askaron.settings', $f['FIELD_NAME']);
	return $out;
};
$before = $dump();
echo 'update: ', var_export((new CAskaronSettings())->Update(['UF_NEW_YEAR' => 1]), true), "\n";
CAskaronSettings::ClearCache();
$after = $dump();
foreach ($after as $k => $v) if (($before[$k] ?? null) !== $v) echo "changed $k: ", var_export($before[$k] ?? null, true), ' -> ', var_export($v, true), "\n";
echo 'fields: ', count($after), ', UF_PHONE_1=', $after['UF_PHONE_1'] ?? '-', "\n";
