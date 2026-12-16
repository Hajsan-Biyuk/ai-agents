"""Собирает разовый PHP: заменить файл на бою с проверкой хеша, копией и атомарной подменой.
python3 mkdeploy.py out.php backup_dir target1=local1=oldsha256 [target2=local2=oldsha256 ...]"""
import base64, sys
out, bdir, *items = sys.argv[1:]
php = ["<?php", "// Выкладка с проверкой хеша и копией. Откат: вернуть файл из копии.",
       "$root = $_SERVER['DOCUMENT_ROOT'];", f"$bdir = $root . {bdir!r};",
       "if (!is_dir($bdir) && !mkdir($bdir, 0755, true)) { exit(\"нет папки копий\\n\"); }",
       "$jobs = [];"]
for it in items:
    target, local, old = it.split('=')
    b64 = base64.b64encode(open(local, 'rb').read()).decode()
    php.append(f"$jobs[] = [{target!r}, {old!r}, '{b64}'];")
php += [
 "foreach ($jobs as [$t, $old, $b64]) {",
 "  $f = $root . $t; $cur = is_file($f) ? hash_file('sha256', $f) : 'нет файла';",
 "  if ($cur !== $old) { exit(\"СТОП: $t изменён на бою ($cur), ничего не записано\\n\"); }",
 "}",
 "foreach ($jobs as [$t, $old, $b64]) {",
 "  $f = $root . $t; $new = base64_decode($b64);",
 "  $bk = $bdir . '/' . str_replace('/', '__', ltrim($t, '/'));",
 "  if (!is_file($bk) && !copy($f, $bk)) { exit(\"СТОП: не сделал копию $t\\n\"); }",
 "  $tmp = $f . '.kwtmp' . getmypid();",
 "  if (file_put_contents($tmp, $new) !== strlen($new)) { @unlink($tmp); exit(\"СТОП: не записал $t\\n\"); }",
 "  @chmod($tmp, fileperms($f) & 0777);",
 "  if (!rename($tmp, $f)) { @unlink($tmp); exit(\"СТОП: не подменил $t\\n\"); }",
 "  if (function_exists('opcache_invalidate')) { opcache_invalidate($f, true); }",
 "  echo \"ok $t \", hash_file('sha256', $f), \" копия \", substr($bk, strlen($root)), \"\\n\";",
 "}",
]
open(out, 'w').write("\n".join(php) + "\n")
