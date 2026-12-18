<?php
// Поля askaron.settings и как их читает сайт (только чтение)
$r = CUserTypeEntity::GetList(['SORT' => 'ASC'], ['ENTITY_ID' => 'ASKARON_SETTINGS']);
while ($f = $r->Fetch()) echo $f['ID'], ' ', $f['FIELD_NAME'], ' ', $f['USER_TYPE_ID'], ' sort=', $f['SORT'], ' val=', json_encode(COption::GetOptionString('askaron.settings', $f['FIELD_NAME'], '-')), "\n";
$d = $_SERVER['DOCUMENT_ROOT'];
echo 'default_option: ', file_exists($d . '/bitrix/modules/askaron.settings/default_option.php') ? 'Y' : 'N', "\n";
echo 'version: ', @include($d . '/bitrix/modules/askaron.settings/install/version.php') ? $arModuleVersion['VERSION'] : '?', "\n";
echo 'grep askaron in local: ';
foreach (['/local/templates/pks/header.php', '/local/templates/pks/footer.php', '/local/php_interface/init.php'] as $f) echo $f, '=', substr_count(file_get_contents($d . $f), 'askaron'), ' ';
echo "\n";
