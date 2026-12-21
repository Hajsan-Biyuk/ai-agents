"""Заливка картинки на pksmarket.ru через run_php_once: hex в теле разового PHP, сверка sha256.
Использование: python3 put_img.py <локальный файл>  → /upload/pks-ny27/<имя>"""

import hashlib
import os
import subprocess
import sys
import tempfile
from pathlib import Path

src = sys.argv[1]
data = Path(src).read_bytes()
name = os.path.basename(src)
sha = hashlib.sha256(data).hexdigest()
php = f"""<?php
$dir = $_SERVER['DOCUMENT_ROOT'] . '/upload/pks-ny27';
if (!is_dir($dir)) mkdir($dir, 0755, true);
$path = $dir . '/{name}';
if (is_file($path) && hash_file('sha256', $path) === '{sha}') {{ echo "{name} ok (already)\\n"; return; }}
$bin = hex2bin('{data.hex()}');
if (hash('sha256', $bin) !== '{sha}') {{ echo "{name} FAIL sha\\n"; return; }}
file_put_contents($path, $bin);
echo '{name} saved ', filesize($path), ' ', hash_file('sha256', $path) === '{sha}' ? 'sha ok' : 'SHA MISMATCH', "\\n";
"""
with tempfile.NamedTemporaryFile(
    "w", suffix=".php", delete=False, encoding="utf-8"
) as f:
    f.write(php)
here = os.path.dirname(os.path.abspath(__file__))
bridge = os.path.join(here, "..", "..", "..", "bitrix_bridge_cursor_compiled")
r = subprocess.run(
    [sys.executable, "tools/run_php_once.py", ".env.pksmarket", "pks", f.name],
    cwd=bridge,
    check=False,
    capture_output=True,
    text=True,
)
os.unlink(f.name)
print(r.stdout.strip(), r.stderr.strip()[-500:])
