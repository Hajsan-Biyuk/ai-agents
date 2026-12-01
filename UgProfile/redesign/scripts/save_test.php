<?php
$dir = $_SERVER['DOCUMENT_ROOT'].'/bitrix/html_pages';
$count = function() use ($dir) { $n = 0; if (is_dir($dir)) foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $f) if (substr($f, -5) === '.html') $n++; return $n; };
echo 'composite pages before: ', $count(), "\n";
CModule::IncludeModule('askaron.settings');
$ok = (new CAskaronSettings)->Update(['UF_NEW_YEAR' => 0]);
echo 'update: ', var_export($ok, true), "\n";
echo 'composite pages after: ', $count(), "\n";
echo 'fields NY=', var_export(CAskaronSettings::GetFields()['UF_NEW_YEAR'] ?? null, true), ' email=', CAskaronSettings::GetFields()['UF_EMAIL'], "\n";
