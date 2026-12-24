<?php
// Разведка 5 (только чтение): как /catalog/ выводит «Каталог стройматериалов в …»
$d = $_SERVER['DOCUMENT_ROOT'];
$t = '/local/templates/pks/components/bitrix/catalog/bootstrap_v4';
echo "=== $t/sections.php\n", file_get_contents($d . "$t/sections.php"), "\n";
echo "=== /catalog/index.php\n", file_get_contents($d . '/catalog/index.php'), "\n";
foreach (glob($d . '/local/templates/pks/components/bitrix/catalog.section.list/*', GLOB_ONLYDIR) as $p) {
  echo '=== csl tpl: ', substr($p, strlen($d)), "\n";
  foreach (glob($p . '/*') as $f) echo '   ', basename($f), ' ', filesize($f), ' ', date('Y-m-d H:i', filemtime($f)), "\n";
}
