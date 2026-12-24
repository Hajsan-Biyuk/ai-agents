<?php
// Разведка 7 (только чтение): где подключён main-section-categories.php (без bitrix/ и upload/)
$d = $_SERVER['DOCUMENT_ROOT'];
$it = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS),
  function ($f) use ($d) { $r = substr($f->getPathname(), strlen($d)); return !preg_match('#^/(bitrix|upload)(/|$)#', $r); }));
foreach ($it as $f) if ($f->isFile() && substr($f->getFilename(), -4) === '.php' && strpos(file_get_contents($f->getPathname()), 'main-section-categories.php') !== false) echo substr($f->getPathname(), strlen($d)), "\n";
echo 'getCurrentCity: ', function_exists('getCurrentCity') ? 'yes' : 'no', ' num_word: ', function_exists('num_word') ? 'yes' : 'no', "\n";
