"""Выкладка на goroddverei34.ru через run_php_once бриджа (папка /include).

python3 -I goroddverei34/tools/deploy_max.py [thanks] [--dry]
  без набора — заказы и источник в MAX (max_leads.php) + страница /thanks/ (backup/2026-12-16-max);
  thanks — «Спасибо» с составом заказа после корзины и «1 клика» (backup/2026-12-16-thanks).
Сверяет md5 файлов на сайте с бэкапом, проверяет синтаксис, пишет; главная/телефон/thanks не 200,
нет нужных скриптов или ошибки PHP — возвращает всё как было. Секретов в выкладке нет.
"""

import base64
import hashlib
import json
import os
import subprocess
import sys
import tempfile
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
BRIDGE = ROOT.parent / "bitrix_bridge_cursor_compiled"
SET = "thanks" if "thanks" in sys.argv else "max"
SETS = {
    "max": [
        "/local/php_interface/tz_source.php",
        "/local/js/source.js",
        "/thanks/.section.php",
        "/thanks/index.php",
        "/local/php_interface/max_leads.php",  # последним: подключает tz_source.php
    ],
    "thanks": [
        "/local/js/gd-thanks.js",
        "/local/php_interface/gd_thanks.php",
        "/thanks/index.php",
        "/local/php_interface/init.php",  # последним: подключает gd_thanks.php
    ],
}
BACKUP = ROOT / "backup" / ("2026-12-16-" + SET)
FILES = SETS[SET]


def b64(data):
    return base64.b64encode(data).decode()


def main():
    files = []
    for p in FILES:
        data = (ROOT / p.lstrip("/")).read_bytes()
        orig = BACKUP / p.lstrip("/")
        orig_data = orig.read_bytes() if orig.exists() else None
        files.append(
            {
                "path": p,
                "b64": b64(data),
                "md5": hashlib.md5(data).hexdigest(),
                "orig_b64": b64(orig_data) if orig_data is not None else None,
                "orig_md5": hashlib.md5(orig_data).hexdigest()
                if orig_data is not None
                else None,
            }
        )
    payload = {"files": files, "dry": "--dry" in sys.argv, "set": SET}
    php = (
        (ROOT / "tools" / "deploy_max.php")
        .read_text()
        .replace("__DATA__", b64(json.dumps(payload).encode()))
    )
    fd, tmp = tempfile.mkstemp(suffix=".php")
    try:
        os.write(fd, php.encode())
        os.close(fd)
        subprocess.run(
            [
                sys.executable,
                "-I",
                "tools/run_php_once.py",
                ".env.goroddverei34",
                "/include",
                tmp,
            ],
            cwd=BRIDGE,
            check=True,
        )
    finally:
        os.remove(tmp)


main()
