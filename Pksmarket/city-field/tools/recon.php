<?php
// Только чтение: файлы цепочки форм + где на сайте формы
$r = $_SERVER['DOCUMENT_ROOT'];
$files = array('/local/tools/ajax.php', '/local/templates/pks/pks-b24.php', '/local/templates/pks/pks-telegram.php',
    '/local/templates/pks/js/app.js', '/local/templates/pks/css/app.css', '/local/templates/pks/footer.php', '/local/templates/pks/header.php');
foreach ($files as $f) {
    $c = @file_get_contents($r . $f);
    echo "@@@FILE " . $f . " " . md5((string)$c) . " " . strlen((string)$c) . " " . date('Y-m-d_H:i', (int)@filemtime($r . $f)) . "\n" . $c . "\n";
}
echo "@@@FILE /_forms.txt\n";
$skip = '#^/(bitrix|upload|node_modules|\.git|vendor|cgi-bin|local/modules)(/|$)#';
$it = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
    new RecursiveDirectoryIterator($r, FilesystemIterator::SKIP_DOTS),
    function ($f) use ($r, $skip) { return !preg_match($skip, substr($f->getPathname(), strlen($r))); }
));
foreach ($it as $f) {
    $p = $f->getPathname();
    if (!preg_match('/\.(php|html|js)$/', $p) || strpos($p, '.min.') !== false || $f->getSize() > 2000000) continue;
    foreach (explode("\n", (string)@file_get_contents($p)) as $n => $l) {
        if (preg_match('/js-form|form-title|<select|usr-tel/', $l)) echo substr($p, strlen($r)) . ':' . ($n + 1) . ': ' . trim(substr($l, 0, 220)) . "\n";
    }
}
