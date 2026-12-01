<?php
AddMessage2Log('проверка записи логов (sheer, 01.12)', 'ugp_test');
echo "log file: ", LOG_FILENAME, " exists=", file_exists(LOG_FILENAME) ? 'Y' : 'N', "\n";
CModule::IncludeModule('askaron.settings');
echo "update: ", var_export((new CAskaronSettings)->Update(['UF_NEW_YEAR' => 1]), true), "\n";
echo "COption now: ", var_export(COption::GetOptionString('askaron.settings', 'UF_NEW_YEAR'), true), " fields: ", var_export(CAskaronSettings::GetFields()['UF_NEW_YEAR'], true), "\n";
