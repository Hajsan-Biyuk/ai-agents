<?php
// Выкладка с проверкой хеша и копией. Откат: вернуть файл из копии.
$root = $_SERVER['DOCUMENT_ROOT'];
$bdir = $root . '/bitrix/php_interface/include/kw_speed_backup_20261216/d7';
if (!is_dir($bdir) && !mkdir($bdir, 0755, true)) { exit("нет папки копий\n"); }
$jobs = [];
// (содержимое файла вырезано: см. init.php в git)
foreach ($jobs as [$t, $old, $b64]) {
  $f = $root . $t; $cur = is_file($f) ? hash_file('sha256', $f) : 'нет файла';
  if ($cur !== $old) { exit("СТОП: $t изменён на бою ($cur), ничего не записано\n"); }
}
foreach ($jobs as [$t, $old, $b64]) {
  $f = $root . $t; $new = base64_decode($b64);
  $bk = $bdir . '/' . str_replace('/', '__', ltrim($t, '/'));
  if (!is_file($bk) && !copy($f, $bk)) { exit("СТОП: не сделал копию $t\n"); }
  $tmp = $f . '.kwtmp' . getmypid();
  if (file_put_contents($tmp, $new) !== strlen($new)) { @unlink($tmp); exit("СТОП: не записал $t\n"); }
  @chmod($tmp, fileperms($f) & 0777);
  if (!rename($tmp, $f)) { @unlink($tmp); exit("СТОП: не подменил $t\n"); }
  if (function_exists('opcache_invalidate')) { opcache_invalidate($f, true); }
  echo "ok $t ", hash_file('sha256', $f), " копия ", substr($bk, strlen($root)), "\n";
}
// Снять загрузку pull для всех из модуля (теперь её делает init.php только вошедшим)
UnRegisterModuleDependences('main', 'OnProlog', 'pull', 'CPullOptions', 'OnProlog');
global $DB;
$r = $DB->Query("SELECT COUNT(*) c FROM b_module_to_module WHERE TO_MODULE_ID='pull' AND MESSAGE_ID='OnProlog'")->Fetch();
echo 'pull OnProlog в модулях: ', $r['c'], "\n";
