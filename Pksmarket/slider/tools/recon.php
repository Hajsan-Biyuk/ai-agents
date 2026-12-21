<?php
// Разведка слайдера главной (только чтение)
$d = $_SERVER['DOCUMENT_ROOT'];
$idx = file_get_contents($d . '/index.php');
echo "=== index.php (", strlen($idx), " bytes)\n", $idx, "\n";
// откуда billbord
foreach (glob($d . '/local/templates/pks/components/bitrix/news.list/*', GLOB_ONLYDIR) as $p) echo 'news.list tpl: ', basename($p), "\n";
$hits = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d . '/local/templates/pks/components', FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) if ($f->isFile() && substr($f->getFilename(), -4) === '.php' && strpos(file_get_contents($f->getPathname()), 'billbord__main') !== false) $hits[] = substr($f->getPathname(), strlen($d));
foreach (glob($d . '/include/*.php') as $f) if (strpos(file_get_contents($f), 'billbord') !== false) $hits[] = substr($f, strlen($d));
echo 'billbord in: ', implode(', ', $hits), "\n";
echo 'component_cache_on: ', COption::GetOptionString('main', 'component_cache_on', 'Y'), "\n";
$r = CSite::GetList($by = 'sort', $o = 'asc');
while ($s = $r->Fetch()) echo 'site ', $s['LID'], ' ', $s['SERVER_NAME'], ' dir=', $s['DIR'], ' domains=', str_replace("\n", ' ', $s['DOMAINS']), "\n";
