"""Выкладка юр. страниц, текста согласия в формах и подвала на richcomfort.ru.

Плашка cookie — родное маркетинговое окно Аспро (ИБ 191, элемент 1550), правится в админке.

python3 -I Richcomfort/legal/deploy.py [--dry]
Через «Командную PHP-строку» админки (бридж не пишет в корень и /local/php_interface).
Изменяемые файлы сверяются по md5 с копиями в backup/2026-12-15-legal; после записи —
проверка страниц, при ошибке всё возвращается как было (файлы и галочка LICENCE_CHECKED).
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
RC = ROOT.parent
BACKUP = RC / "backup" / "2026-12-15-legal"

# путь на сайте → исходник
FILES = {
    "/privacy-policy/index.php": ROOT / "privacy-policy/index.php",
    "/soglasie-na-obrabotku-personalnyh-dannyh/index.php": ROOT
    / "soglasie-na-obrabotku-personalnyh-dannyh/index.php",
    "/include/licenses_text.php": ROOT / "include/licenses_text.php",
    "/include/footer/confidentiality.php": ROOT / "include/footer/confidentiality.php",
    "/include/footer/copy.php": ROOT / "include/footer/copy.php",
    "/include/licenses_detail.php": ROOT / "include/licenses_detail.php",
}
INN = "234803461240"
CONSENT = "/soglasie-na-obrabotku-personalnyh-dannyh/"
CHECKS = [
    {
        "path": "/privacy-policy/",
        "status": 200,
        "has": ['id="pagetitle"', INN, CONSENT],
    },
    {
        "path": CONSENT,
        "status": 200,
        "has": ['id="pagetitle"', INN, "/privacy-policy/"],
    },
    {
        "path": "/",
        "status": 200,
        "has": [
            "/local/js/source.js",
            "ИНН " + INN,
            'href="/privacy-policy/"',
            'href="' + CONSENT + '"',
        ],
    },
    {
        "path": "/ajax/form.php?id=155",
        "status": 200,
        "has": ["(ИНН " + INN + ")", 'href="' + CONSENT + '"'],
        "not": ['checked name="licenses_popup"'],
    },
    {
        "path": "/include/licenses_detail.php",
        "status": 301,
        "has": ["/privacy-policy/"],
    },
]


def main():
    files = []
    for path, src in FILES.items():
        data = src.read_bytes()
        orig = BACKUP / path.strip("/").replace("/", "__")
        files.append(
            {
                "path": path,
                "b64": base64.b64encode(data).decode(),
                "md5": hashlib.md5(data).hexdigest(),
                "orig": hashlib.md5(orig.read_bytes()).hexdigest()
                if orig.exists()
                else None,
            }
        )
    payload = {"files": files, "checks": CHECKS, "dry": "--dry" in sys.argv}
    php = (
        (ROOT / "deploy.php")
        .read_text()
        .replace("__DATA__", base64.b64encode(json.dumps(payload).encode()).decode())
    )
    fd, tmp = tempfile.mkstemp(suffix=".php")
    try:
        os.write(fd, php.encode())
        os.close(fd)
        subprocess.run(
            [sys.executable, "-I", str(RC / "tools" / "admin_php.py"), tmp], check=True
        )
    finally:
        os.remove(tmp)


main()
