"""Генерирует tools/install.php (разовый PHP): проверка md5 оригиналов, бэкап, атомарная запись, сверка."""
import base64, hashlib
from pathlib import Path
here = Path(__file__).resolve().parent.parent
site = here / 'site'
expect = {'/index.php': 'e8de4f0b70a02b926bc566b599f699bc', '/local/plates/forms/feedback-file-form.php': 'a134b6d7fd830002ecc9d26e1c897e27'}
files = ['/index.php', '/local/plates/forms/feedback-file-form.php', '/local/templates/svd/css/svd-calc.css', '/local/templates/svd/img/svd-calc-bg.webp']
rows = []
for f in files:
    b = (site / f.lstrip('/')).read_bytes()
    rows.append("['%s', '%s', '%s', '%s']" % (f, expect.get(f, ''), hashlib.md5(b).hexdigest(), base64.b64encode(b).decode()))
php = r'''<?php
$root = $_SERVER['DOCUMENT_ROOT'];
$files = [%s];
$bak = $root . '/local/backup/svd-calc-2026-12-16';
foreach ($files as [$f, $old, $new, $b64]) {
    $cur = is_file($root . $f) ? md5_file($root . $f) : '';
    if ($cur === $new) continue;
    if ($old !== '' && $cur !== $old) { echo "STOP: $f изменён на сайте (md5 $cur), ничего не записано\n"; exit; }
    if ($old === '' && $cur !== '') { echo "STOP: $f уже существует (md5 $cur), ничего не записано\n"; exit; }
}
if (!is_dir($bak) && !mkdir($bak, 0755, true)) { echo "STOP: нет папки бэкапа\n"; exit; }
foreach ($files as [$f, $old, $new, $b64]) {
    if ($old !== '' && !is_file($bak . '/' . basename($f))) copy($root . $f, $bak . '/' . basename($f));
}
foreach ($files as [$f, $old, $new, $b64]) {
    $path = $root . $f;
    if (is_file($path) && md5_file($path) === $new) { echo "= $f уже актуален\n"; continue; }
    $tmp = $path . '.svdcalc.tmp';
    if (file_put_contents($tmp, base64_decode($b64)) === false || md5_file($tmp) !== $new) { @unlink($tmp); echo "FAIL: $f не записан\n"; exit; }
    if (is_file($path)) @chmod($tmp, fileperms($path) & 0777); else @chmod($tmp, 0644);
    if (!rename($tmp, $path)) { @unlink($tmp); echo "FAIL: $f rename\n"; exit; }
    echo "OK $f " . md5_file($path) . "\n";
}
if (function_exists('opcache_invalidate')) { opcache_invalidate($root . '/index.php', true); opcache_invalidate($root . '/local/plates/forms/feedback-file-form.php', true); }
echo "backup: " . implode(', ', array_diff(scandir($bak), ['.', '..'])) . "\n";
echo "option svd_calc_v2 = " . \Bitrix\Main\Config\Option::get('main', 'svd_calc_v2', 'N') . "\n";
''' % ',\n'.join(rows)
(here / 'tools' / 'install.php').write_text(php, encoding='utf-8')
print('install.php', len(php), 'bytes')
