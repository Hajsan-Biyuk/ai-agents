"""Выкладка Telegram-заявок на micoola.ru через run_php_once (бридж не пишет init.php и /local/tools).

python3 Micoola/tg/deploy.py [--dry]
Сверяет md5 оригиналов, проверяет синтаксис PHP на сервере, после записи грузит главную;
не 200 / нет source.js / ошибка PHP — возвращает всё как было.
"""

import base64
import hashlib
import json
import os
import subprocess
import sys
from pathlib import Path

ROOT = os.path.dirname(os.path.abspath(__file__))
BRIDGE = os.path.join(ROOT, "..", "..", "bitrix_bridge_cursor_compiled")
BACKUP = os.path.join(ROOT, "..", "backup", "2026-12-11-tg")

NEW = [
    "/local/php_interface/include/tz_source.php",
    "/local/php_interface/include/micoola_tg.php",
    "/local/templates/vekko/js/source.js",
]
CHANGED = [
    "/local/tools/ajax.php",
    "/local/templates/vekko/header.php",
    "/local/php_interface/init.php",
]  # init.php последним


def env():
    out = {}
    for line in Path(BRIDGE, ".env.micoola").read_text().splitlines():
        if "=" in line:
            k, v = line.strip().split("=", 1)
            out[k] = v
    return out


def main():
    e = env()
    files = []
    for p in NEW + CHANGED:
        data = Path(ROOT + p).read_bytes()
        orig = None
        if p in CHANGED:
            orig = hashlib.md5(
                Path(BACKUP, p.strip("/").replace("/", "__")).read_bytes()
            ).hexdigest()
        files.append(
            {
                "path": p,
                "b64": base64.b64encode(data).decode(),
                "md5": hashlib.md5(data).hexdigest(),
                "orig": orig,
            }
        )
    payload = {
        "files": files,
        "token": e["MICOOLA_TG_TOKEN"],
        "chat": e["MICOOLA_TG_CHAT"],
        "dry": "--dry" in sys.argv,
    }
    php = (
        Path(ROOT, "deploy.php")
        .read_text()
        .replace("__DATA__", base64.b64encode(json.dumps(payload).encode()).decode())
    )
    tmp = "/tmp/mic/tg_deploy_run.php"
    Path(tmp).write_text(php)
    try:
        subprocess.run(
            [sys.executable, "tools/run_php_once.py", ".env.micoola", "vekko", tmp],
            cwd=BRIDGE,
            check=True,
        )
    finally:
        os.remove(tmp)  # в нём токен


main()
