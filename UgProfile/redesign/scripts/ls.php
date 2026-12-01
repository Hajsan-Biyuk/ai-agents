<?php
$root = $_SERVER['DOCUMENT_ROOT'];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/local/templates/profile', FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) { $p = substr($f->getPathname(), strlen($root)); if (strpos($p, '/images/') !== false || preg_match('~\.(jpg|png|webp|svg|gif|woff2?|ttf|eot|otf)$~i', $p)) continue; echo $p, "\t", $f->getSize(), "\n"; }
echo "\n--- fonts/images counts\n";
foreach (glob($root.'/local/templates/profile/*', GLOB_ONLYDIR) as $d) echo $d, "\n";
foreach (glob($root.'/local/templates/profile/fonts/*') ?: [] as $d) echo basename($d), "\n";
echo "\n--- root\n"; foreach (glob($root.'/*') as $d) echo basename($d), is_dir($d)?'/':'', "\n";
echo "\n--- index.php\n"; echo file_get_contents($root.'/index.php');
echo "\n--- include\n"; foreach (glob($root.'/include/*') as $d) echo basename($d), "\n";
