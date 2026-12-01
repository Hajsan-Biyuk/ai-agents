<?php
echo 'COption UF_NEW_YEAR=', var_export(COption::GetOptionString('askaron.settings', 'UF_NEW_YEAR'), true), "\n";
echo 'COption UF_EMAIL=', var_export(COption::GetOptionString('askaron.settings', 'UF_EMAIL'), true), "\n";
CModule::IncludeModule('askaron.settings');
CAskaronSettings::ClearCache();
echo 'fields NY=', var_export(CAskaronSettings::GetFields()['UF_NEW_YEAR'] ?? null, true), "\n";
echo file_get_contents($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/askaron.settings/include.php');
$r = $GLOBALS['DB']->Query("SELECT NAME, VALUE FROM b_option WHERE MODULE_ID='askaron.settings'"); while ($o = $r->Fetch()) echo "b_option ", $o['NAME'], '=', mb_substr($o['VALUE'], 0, 40), "\n";
