<?php
// Разведка 2 (только чтение): блок категорий главной + где «Каталог стройматериалов в»
$d = $_SERVER['DOCUMENT_ROOT'];
foreach (['/include/main-section-categories.php', '/include/main-section-categories-2.php'] as $p) {
  echo "=== $p mtime ", date('Y-m-d H:i:s', filemtime($d . $p)), "\n", file_get_contents($d . $p), "\n";
}
// копии/бэкапы рядом
foreach (glob($d . '/include/main-section-categories*') as $f) echo 'file: ', substr($f, strlen($d)), ' ', filesize($f), ' ', date('Y-m-d H:i', filemtime($f)), "\n";
$hits = [];
foreach ([$d . '/local/templates/pks', $d . '/include', $d . '/catalog'] as $root) {
  $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
  foreach ($it as $f) {
    if (!$f->isFile() || substr($f->getFilename(), -4) !== '.php') continue;
    $c = file_get_contents($f->getPathname());
    if (strpos($c, 'Каталог стройматериалов') !== false || strpos($c, 'catalog.section.list') !== false)
      $hits[] = substr($f->getPathname(), strlen($d)) . '  mtime ' . date('Y-m-d H:i', $f->getMTime());
  }
}
echo "=== 'Каталог стройматериалов' / catalog.section.list in:\n", implode("\n", $hits), "\n";
