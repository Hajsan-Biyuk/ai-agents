"""Выкладка редизайна richcomfort.ru (главная, акция, шапка и подвал) под флагом rc_preview.

python3 -I Richcomfort/redesign/deploy.py [--dry]

Файлы из site/ ложатся в тот же путь от корня сайта. Три файла Аспро (header.php, footer.php,
element_1.php акций) — форки: на сайте они должны совпадать с копией в orig/ или с новой версией.
После записи — проверка страниц: без cookie старый вид, с ?rc_preview=1 новый. Ошибка — всё откатывается.
Для всех посетителей редизайн включается только RC_DEFAULT_ON = true в rc/flag.php (по команде).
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
SITE = ROOT / "site"
TPL = "/bitrix/templates/aspro-allcorp3/"
ORIG = {
    TPL + "header.php": ROOT / "orig/header.php",
    TPL + "footer.php": ROOT / "orig/footer.php",
    TPL + "components/bitrix/news/sale/page_blocks/element_1.php": ROOT / "orig/element_1.php",
}
SALE = "/sales/skidka-do-70-na-vystavochnye-obraztsy-nemetskikh-kukhon/"
CHECKS = [
    # без cookie — сайт как был
    {"path": "/", "has": ['id="footer"'], "not": ["rc-header", "/rc/css/"]},
    {"path": SALE, "has": ["detail-maxwidth"], "not": ["rc-shero", "rc-header"]},
    # предпросмотр
    {
        "path": "/?rc_preview=1",
        "has": ['id="rc-header"', 'class="rc-home"', 'id="rc-footer"', "/rc/css/", "rc-overlay"],
        "not": ['id="mobileheader"', 'id="footer"'],
        "h1": 1,
    },
    {
        "path": SALE + "?rc_preview=1",
        "has": ['class="rc-shero"', "rc-sale-page", 'id="rc-footer"'],
        "not": ["page-top-wrapper"],
        "h1": 1,
    },
    {"path": "/contacts/?rc_preview=1", "has": ['id="rc-header"', 'id="pagetitle"', 'id="rc-footer"']},
    {"path": "/product/?rc_preview=1", "has": ['id="rc-header"', 'id="rc-footer"']},
    {"path": "/sales/?rc_preview=1", "has": ['id="rc-header"', 'id="pagetitle"']},
]


def main():
    files = []
    for src in sorted(p for p in SITE.rglob("*") if p.is_file() and p.name != ".DS_Store"):
        path = "/" + src.relative_to(SITE).as_posix()
        data = src.read_bytes()
        orig = ORIG.get(path)
        files.append(
            {
                "path": path,
                "b64": base64.b64encode(data).decode(),
                "md5": hashlib.md5(data).hexdigest(),
                "orig": hashlib.md5(orig.read_bytes()).hexdigest() if orig else None,
            }
        )
    assert all(any(f["path"] == p for f in files) for p in ORIG), "нет форка Аспро в site/"
    payload = {"files": files, "checks": CHECKS, "dry": "--dry" in sys.argv}
    php = (ROOT / "deploy.php").read_text().replace("__DATA__", base64.b64encode(json.dumps(payload).encode()).decode())
    fd, tmp = tempfile.mkstemp(suffix=".php")
    try:
        os.write(fd, php.encode())
        os.close(fd)
        subprocess.run([sys.executable, "-I", str(RC / "tools" / "admin_php.py"), tmp], check=True)
    finally:
        os.remove(tmp)


main()
