<?php
// Разведка под новогоднее оформление (только чтение)
use Bitrix\Main\ModuleManager;
foreach (['askaron.settings', 'intec.core', 'aspro.max'] as $m) echo $m, ': ', ModuleManager::isModuleInstalled($m) ? 'Y' : 'N', "\n";
echo 'composite: ', class_exists('\Bitrix\Main\Composite\Helper') && \Bitrix\Main\Composite\Helper::isOn() ? 'ON' : 'OFF', "\n";
echo 'component_cache_on: ', COption::GetOptionString('main', 'component_cache_on', 'Y'), "\n";
echo 'php: ', PHP_VERSION, "\n";
$r = CSite::GetList($by = 'sort', $o = 'asc');
while ($s = $r->Fetch()) {
    echo 'site ', $s['LID'], ' ', $s['SERVER_NAME'], ' ', $s['DIR'], ' tpl:';
    $t = CSite::GetTemplateList($s['LID']);
    while ($x = $t->Fetch()) echo ' ', $x['TEMPLATE'], '[', $x['CONDITION'], ']';
    echo "\n";
}
$d = $_SERVER['DOCUMENT_ROOT'];
foreach (glob($d . '/local/templates/*', GLOB_ONLYDIR) as $p) echo 'tpl dir: ', $p, "\n";
foreach (glob($d . '/local/templates/pks/*') as $p) echo '  ', basename($p), (is_dir($p) ? '/' : ' ' . filesize($p)), "\n";
foreach (glob($d . '/local/templates/pks/css/*') as $p) echo '  css/', basename($p), "\n";
foreach (glob($d . '/local/templates/pks/js/*') as $p) echo '  js/', basename($p), "\n";
echo 'init: ', file_exists($d . '/local/php_interface/init.php') ? 'local' : '', file_exists($d . '/bitrix/php_interface/init.php') ? ' bitrix' : '', "\n";
foreach (glob($d . '/local/php_interface/*') as $p) echo '  php_interface/', basename($p), "\n";
$ny = [];
foreach (['/local/templates/pks/header.php', '/local/templates/pks/footer.php', '/local/php_interface/init.php'] as $f) {
    $c = @file_get_contents($d . $f);
    if (preg_match_all('/new.?year|newyear|ny_|снег|snow/i', $c, $mm)) $ny[$f] = array_unique($mm[0]);
}
echo 'ny marks: ', json_encode($ny, JSON_UNESCAPED_UNICODE), "\n";
// пункты меню админки, добавленные в local
foreach (glob($d . '/local/admin/*') ?: [] as $p) echo 'local/admin: ', basename($p), "\n";
foreach (glob($d . '/bitrix/admin/pks*') ?: [] as $p) echo 'bitrix/admin: ', basename($p), "\n";
$o = Bitrix\Main\Config\Option::getForModule('pks');
echo 'pks options: ', json_encode($o, JSON_UNESCAPED_UNICODE), "\n";
