<?php
$have = CUserTypeEntity::GetList([], ['ENTITY_ID' => 'ASKARON_SETTINGS', 'FIELD_NAME' => 'UF_NEW_YEAR'])->Fetch();
if ($have) { echo "exists ID ", $have['ID'], "\n"; }
else {
	$label = ['ru' => 'Новогоднее оформление сайта', 'en' => 'New Year design'];
	$id = (new CUserTypeEntity)->Add([
		'ENTITY_ID' => 'ASKARON_SETTINGS', 'FIELD_NAME' => 'UF_NEW_YEAR', 'USER_TYPE_ID' => 'boolean',
		'SORT' => 5, 'MULTIPLE' => 'N', 'MANDATORY' => 'N', 'SHOW_FILTER' => 'N', 'SHOW_IN_LIST' => 'Y', 'EDIT_IN_LIST' => 'Y',
		'SETTINGS' => ['DEFAULT_VALUE' => 0, 'DISPLAY' => 'CHECKBOX', 'LABEL_CHECKBOX' => 'Включить (шапка Деда Мороза, зимнее фото на главной)'],
		'EDIT_FORM_LABEL' => $label, 'LIST_COLUMN_LABEL' => $label, 'LIST_FILTER_LABEL' => $label,
		'HELP_MESSAGE' => ['ru' => 'После сохранения кеш страниц сбрасывается автоматически.'],
	]);
	echo $id ? "created ID $id\n" : "ERROR ".($GLOBALS['APPLICATION']->GetException() ? $GLOBALS['APPLICATION']->GetException()->GetString() : '')."\n";
}
CAskaronSettings::ClearCache();
echo 'COption=', var_export(COption::GetOptionString('askaron.settings', 'UF_NEW_YEAR'), true), ' fields=', var_export(CAskaronSettings::GetFields()['UF_NEW_YEAR'] ?? null, true), "\n";
echo "include.php:\n", file_get_contents($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/askaron.settings/include.php');
