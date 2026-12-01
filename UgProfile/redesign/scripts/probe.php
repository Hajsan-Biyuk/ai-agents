<?php
$r = CUserTypeEntity::GetList([], ['FIELD_NAME' => 'UF_EMAIL']);
while ($f = $r->Fetch()) echo 'UF: ', $f['ENTITY_ID'], ' ', $f['FIELD_NAME'], ' ', $f['USER_TYPE_ID'], "\n";
$r = CUserTypeEntity::GetList(['SORT'=>'ASC'], ['ENTITY_ID' => 'ASKARON_SETTINGS']);
while ($f = $r->Fetch()) echo $f['ID'],' ', $f['FIELD_NAME'], ' ', $f['USER_TYPE_ID'], ' sort=', $f['SORT'], "\n";
$root = $_SERVER['DOCUMENT_ROOT'];
foreach (['/bitrix/modules/askaron.settings', '/local/modules/askaron.settings'] as $d) if (is_dir($root.$d)) { echo "DIR $d\n"; foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.$d, FilesystemIterator::SKIP_DOTS)) as $f) echo substr($f, strlen($root)), "\n"; }
echo "composite: ", class_exists('\Bitrix\Main\Composite\Helper') ? (\Bitrix\Main\Composite\Helper::isOn() ? 'on' : 'off') : 'n/a', "\n";
echo "opt sample: ", COption::GetOptionString('askaron.settings', 'UF_EMAIL'), "\n";
