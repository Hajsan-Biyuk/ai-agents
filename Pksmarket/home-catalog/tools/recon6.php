<?php
// Разведка 6 (только чтение): шаблон catalog.section.list/bootstrap_v4 и параметры каталога
$d = $_SERVER['DOCUMENT_ROOT'];
$t = '/local/templates/pks/components/bitrix/catalog.section.list/bootstrap_v4';
foreach (["$t/template.php", "$t/result_modifier.php"] as $p) echo "=== $p\n", file_get_contents($d . $p), "\n";
echo "=== /catalog/_catalog_param.php\n", file_get_contents($d . '/catalog/_catalog_param.php'), "\n";
