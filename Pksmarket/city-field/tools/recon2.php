<?php
// Только чтение: разметка форм, стили, где формы подключены
$r = $_SERVER['DOCUMENT_ROOT'];
$files = glob($r . '/include/forms/*.php');
foreach (array('/local/templates/pks/css/main.css', '/local/templates/pks/css/media.css', '/legal-entities/index.php') as $f) $files[] = $r . $f;
foreach ($files as $p) {
    $c = @file_get_contents($p);
    echo "@@@FILE " . substr($p, strlen($r)) . " " . md5((string)$c) . " " . strlen((string)$c) . "\n" . $c . "\n";
}
echo "@@@FILE /_includes.txt\n";
$skip = '#^/(bitrix|upload|node_modules|\.git|vendor|cgi-bin|local/modules)(/|$)#';
$it = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
    new RecursiveDirectoryIterator($r, FilesystemIterator::SKIP_DOTS),
    function ($f) use ($r, $skip) { return !preg_match($skip, substr($f->getPathname(), strlen($r))); }
));
foreach ($it as $f) {
    $p = $f->getPathname();
    if (!preg_match('/\.php$/', $p) || $f->getSize() > 2000000) continue;
    foreach (explode("\n", (string)@file_get_contents($p)) as $n => $l) {
        if (preg_match('#include/forms/|app\.js#', $l)) echo substr($p, strlen($r)) . ':' . ($n + 1) . ': ' . trim(substr($l, 0, 220)) . "\n";
    }
}
