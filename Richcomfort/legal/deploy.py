"""Выкладка юр. страниц, текста согласия в формах и подвала на richcomfort.ru.

Плашка cookie — родное маркетинговое окно Аспро (ИБ 191, элемент 1550), правится в админке.

python3 -I Richcomfort/legal/deploy.py [--dry]
Через «Командную PHP-строку» админки (бридж не пишет в корень и /local/php_interface).
Изменяемые файлы сверяются по md5 с копиями прошлой выкладки (BACKUP); после записи —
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
# копии боевых файлов до последней выкладки (сверка md5): 18.12 — смена оператора на ООО «СТАНДАРТ»,
# 28.12 — политика под плашку cookie и без Google Analytics (152-ФЗ)
BACKUP = RC / "backup" / "2026-12-28-consent"

# путь на сайте → исходник
FILES = {
    "/privacy-policy/index.php": ROOT / "privacy-policy/index.php",
    "/privacy-policy/.section.php": ROOT / "privacy-policy/.section.php",
    "/soglasie-na-obrabotku-personalnyh-dannyh/index.php": ROOT
    / "soglasie-na-obrabotku-personalnyh-dannyh/index.php",
    "/soglasie-na-obrabotku-personalnyh-dannyh/.section.php": ROOT
    / "soglasie-na-obrabotku-personalnyh-dannyh/.section.php",
    "/include/licenses_text.php": ROOT / "include/licenses_text.php",
    "/include/footer/confidentiality.php": ROOT / "include/footer/confidentiality.php",
    "/include/footer/copy.php": ROOT / "include/footer/copy.php",
    "/include/licenses_detail.php": ROOT / "include/licenses_detail.php",
}
INN = "2308112367"
OLD_INN = "234803461240"
CONSENT = "/soglasie-na-obrabotku-personalnyh-dannyh/"
CHECKS = [
    {
        "path": "/privacy-policy/",
        "status": 200,
        "has": [
            'id="pagetitle"',
            INN,
            CONSENT,
            "ООО «СТАНДАРТ»",
            'font_13">Политика конфиденциальности',
            "Дата редакции: 28.12.2026",
            "VK Реклама",
            "Настройки cookie",
        ],
        "not": [OLD_INN, "Google Analytics"],
    },
    {
        "path": CONSENT,
        "status": 200,
        "has": [
            'id="pagetitle"',
            INN,
            "/privacy-policy/",
            "ООО «СТАНДАРТ»",
            'font_13">Согласие на обработку персональных данных',
        ],
        "not": [OLD_INN],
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
        "not": [OLD_INN],
    },
    {
        "path": "/ajax/form.php?id=155",
        "status": 200,
        "has": ["(ИНН " + INN + ")", 'href="' + CONSENT + '"'],
        "not": ['checked name="licenses_popup"', OLD_INN],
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
