<?php
// Разведка: пустой grid-categories на главной (только чтение)
$d = $_SERVER['DOCUMENT_ROOT'];
$idx = file_get_contents($d . '/index.php');
echo "=== index.php ", strlen($idx), " bytes, mtime ", date('Y-m-d H:i', filemtime($d . '/index.php')), "\n", $idx, "\n";
$hits = [];
foreach ([$d . '/local/templates/pks', $d . '/include', $d . '/local/components', $d . '/bitrix/templates'] as $root) {
  if (!is_dir($root)) continue;
  $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
  foreach ($it as $f) {
    if (!$f->isFile() || substr($f->getFilename(), -4) !== '.php') continue;
    if (strpos($f->getPathname(), '/cache/') !== false) continue;
    if (strpos(file_get_contents($f->getPathname()), 'grid-categories') !== false)
      $hits[] = substr($f->getPathname(), strlen($d)) . '  mtime ' . date('Y-m-d H:i', $f->getMTime());
  }
}
echo "=== grid-categories in:\n", implode("\n", $hits), "\n";
