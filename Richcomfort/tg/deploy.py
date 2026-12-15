"""Выкладка Telegram-заявок на richcomfort.ru через «Командную PHP-строку» админки.

python3 -I Richcomfort/tg/deploy.py [--dry]
Файлы только новые (init.php на сайте не было). Проверяет синтаксис PHP на сервере,
после записи сбрасывает композит и грузит главную; не 200 / нет source.js — удаляет записанное.
Токен и чат — RICHCOMFORT_TG_TOKEN / RICHCOMFORT_TG_CHAT из .env.richcomfort.
"""

import base64
import hashlib
import json
import os
import subprocess
import sys
import tempfile
from pathlib import Path

ROOT = Path(__file__).resolve().parent
ENV = ROOT.parent.parent / "bitrix_bridge_cursor_compiled" / ".env.richcomfort"
ADMIN_PHP = ROOT.parent / "tools" / "admin_php.py"

FILES = [
    "/local/php_interface/include/tz_source.php",
    "/local/php_interface/include/richcomfort_tg.php",
    "/local/js/source.js",
    "/local/php_interface/init.php",  # последним: подключает остальное
]


def main():
    env = dict(
        line.strip().split("=", 1)
        for line in ENV.read_text().splitlines()
        if "=" in line
    )
    files = []
    for p in FILES:
        data = (ROOT / p.lstrip("/")).read_bytes()
        files.append(
            {
                "path": p,
                "b64": base64.b64encode(data).decode(),
                "md5": hashlib.md5(data).hexdigest(),
            }
        )
    payload = {
        "files": files,
        "token": env["RICHCOMFORT_TG_TOKEN"],
        "chat": env["RICHCOMFORT_TG_CHAT"],
        "dry": "--dry" in sys.argv,
    }
    php = (
        (ROOT / "deploy.php")
        .read_text()
        .replace("__DATA__", base64.b64encode(json.dumps(payload).encode()).decode())
    )
    fd, tmp = tempfile.mkstemp(suffix=".php")
    try:
        os.write(fd, php.encode())
        os.close(fd)
        subprocess.run([sys.executable, "-I", str(ADMIN_PHP), tmp], check=True)
    finally:
        os.remove(tmp)  # в нём токен


main()
