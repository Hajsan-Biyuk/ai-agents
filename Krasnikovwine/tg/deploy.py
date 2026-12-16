"""Выкладка Telegram-заявок на krasnikovwine.ru через run_php_once (бридж не пишет init.php и /bitrix/tools).

python3 Krasnikovwine/tg/deploy.py [--dry]
Сверяет md5 оригиналов, синтаксис PHP на сервере; после записи грузит главную, оформление,
ajax.php и app.js — не 200 / ошибка PHP → возвращает всё как было. Токен бота берёт на сервере.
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
BRIDGE = ROOT.parent.parent / "bitrix_bridge_cursor_compiled"

# путь на сайте → md5 оригинала (None — новый файл)
FILES = {
    "/bitrix/php_interface/include/tz_source.php": None,
    "/bitrix/php_interface/include/kw_tg.php": None,
    "/bitrix/templates/eshop_bootstrap_v4/js/app.js": "7ef6493e175ec201a1c26ce2234a4978",
}
INIT_MD5 = "e5ba3f788299df9edc4e9db493858a9c"
AJAX_MD5 = "53804e6ae02469ba1b9d5e9870a108c6"
INIT_ADD = """
// Sheer 16.12.2026: заявки с форм, брони (заказы) и обратная связь → Telegram «красников заявки» (источник шифром)
require_once __DIR__ . '/include/kw_tg.php';
\\Bitrix\\Main\\EventManager::getInstance()->addEventHandler('sale', 'OnSaleOrderSaved', ['KwTg', 'onOrderSaved']);
AddEventHandler('main', 'OnBeforeEventAdd', ['KwTg', 'onMailEvent']);

"""
AJAX_ADD = "\n\t\tif (class_exists('KwTg')) KwTg::form($form_title, $form_param); // Sheer 16.12.2026: заявка → Telegram"


def main():
    files = []
    for path, orig in FILES.items():
        data = (ROOT / path.lstrip("/")).read_bytes()
        files.append(
            {
                "path": path,
                "b64": base64.b64encode(data).decode(),
                "md5": hashlib.md5(data).hexdigest(),
                "orig": orig,
            }
        )
    payload = {
        "files": files,
        "init_md5": INIT_MD5,
        "ajax_md5": AJAX_MD5,
        "init_add": INIT_ADD,
        "ajax_add": AJAX_ADD,
        "dry": "--dry" in sys.argv,
    }
    php = (
        (ROOT / "deploy.php")
        .read_text(encoding="utf-8")
        .replace("__DATA__", base64.b64encode(json.dumps(payload).encode()).decode())
    )
    with tempfile.TemporaryDirectory() as tmp:
        script = os.path.join(tmp, "kw_tg_deploy.php")
        Path(script).write_text(php, encoding="utf-8")
        subprocess.run(
            [
                sys.executable,
                "tools/run_php_once.py",
                ".env.krasnikovwine",
                "/include",
                script,
            ],
            cwd=BRIDGE,
            check=True,
        )


main()
