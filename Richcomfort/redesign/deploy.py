"""Выкладка редизайна richcomfort.ru (главная, акция, шапка и подвал) под флагом rc_preview.

python3 -I Richcomfort/redesign/deploy.py [--dry]

Файлы из site/ ложатся в тот же путь от корня сайта. Три файла Аспро (header.php, footer.php,
element_1.php акций) — форки: на сайте они должны совпадать с копией в orig/ или с новой версией.
После записи — проверка страниц: старый и новый вид (по RC_DEFAULT_ON). Ошибка — всё откатывается.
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
    TPL + "components/bitrix/news/sale/page_blocks/element_1.php": ROOT
    / "orig/element_1.php",
}
SALE = "/sales/skidka-do-70-na-vystavochnye-obraztsy-nemetskikh-kukhon/"
# Включён для всех (RC_DEFAULT_ON = true) — без cookie новый вид, ?rc_preview=0 старый; выключен — наоборот.
ALL_ON = (
    'define("RC_DEFAULT_ON", true)'
    in (SITE / "local/templates/.default/rc/flag.php").read_text()
)
NEW, OLD = ("", "?rc_preview=0") if ALL_ON else ("?rc_preview=1", "")
CHECKS = [
    # старый вид
    {
        "path": "/" + OLD,
        "has": ['id="footer"'],
        # rc/css/consent.css (плашка cookie) есть и в старом виде — ищем именно стили редизайна
        "not": ["rc-header", "/rc/css/rc.css", "/rc/css/A.rc.css"],
    },
    {"path": SALE + OLD, "has": ["detail-maxwidth"], "not": ["rc-shero", "rc-header"]},
    # новый вид
    {
        "path": "/" + NEW,
        "has": [
            'id="rc-header"',
            'class="rc-home"',
            'id="rc-footer"',
            "/rc/css/",
            "rc-overlay",
            # первый экран — ИБ «Главный экран (главная страница)», 194
            'class="rc-first"',
            'class="rc-first__kpi"',
            'id="zayavka"',
            # 152-ФЗ: плашка cookie, счётчики выключены до «Принять» (rc/consent.php), отдельная галочка рекламы
            'id="rc-consent"',
            "data-rc-consent",
            "data-rc-consent-open",
            'name="rc_subscribe_ads"',
        ],
        "not": [
            'id="mobileheader"',
            'id="footer"',
            "rc-hero__slides",
            "googletagmanager.com",  # Google Analytics убран 28.12
            "G-RKZ3K520WD",
            "top-fwz1.mail.ru/counter",  # noscript-пиксель
        ],
        "h1": 1,
    },
    # окна форм Аспро приходят AJAX-ом со скриптом VK-пикселя — тоже выключен до согласия (s1/init.php)
    {
        "path": "/ajax/form.php?id=155",
        "has": ["data-rc-consent"],
        "not": ["<script>var _tmr", '<script type="text/javascript"> var _tmr'],
    },
    {
        "path": "/cabinet/subscribe/",
        "has": [
            'name="licenses_subscribe"',
            'name="licenses_subscribe_ads"',
            'id="rc-consent"',
        ],
    },
    # посадка распродажи включена для всех с 24.12 (ИБ 195, элемент 19216 активен).
    # Если посадку выключат в админке — здесь вернуть 'class="rc-shero"' вместо lp-классов.
    {
        "path": SALE + NEW,
        "has": [
            'class="rc-lp"',
            'class="lp-hero"',
            'class="lp-card"',
            'data-lp-form="zapis"',
            "sale-lp.css",  # mod_pagespeed переименовывает в A.sale-lp.css,qv=…
            "rc-sale-page",
            'id="rc-footer"',
        ],
        "not": ['class="rc-shero"', "page-top-wrapper"],
        "h1": 1,
    },
    {
        "path": "/contacts/" + NEW,
        "has": ['id="rc-header"', 'id="pagetitle"', 'id="rc-footer"'],
    },
    {"path": "/product/" + NEW, "has": ['id="rc-header"', 'id="rc-footer"']},
    {"path": "/sales/" + NEW, "has": ['id="rc-header"', 'id="pagetitle"']},
    # страница «Спасибо»: свой h1, заголовок Аспро скрыт, noindex
    {
        "path": "/spasibo/" + NEW,
        "has": ['class="rc-thanks"', "noindex", 'id="rc-footer"'],
        "not": ['id="pagetitle"'],
        "h1": 1,
    },
]


def git_md5(src):
    """md5 файла в последнем коммите: такая версия должна лежать на сайте (или уже новая)."""
    r = subprocess.run(
        ["git", "show", "HEAD:./" + src.name],
        cwd=src.parent,
        capture_output=True,
        check=False,
    )
    return hashlib.md5(r.stdout).hexdigest() if r.returncode == 0 else None


def main():
    files = []
    for src in sorted(
        p for p in SITE.rglob("*") if p.is_file() and p.name != ".DS_Store"
    ):
        path = "/" + src.relative_to(SITE).as_posix()
        data = src.read_bytes()
        orig = ORIG.get(path)
        files.append(
            {
                "path": path,
                "b64": base64.b64encode(data).decode(),
                "md5": hashlib.md5(data).hexdigest(),
                "orig": hashlib.md5(orig.read_bytes()).hexdigest() if orig else None,
                "prev": git_md5(src),
            }
        )
    assert all(any(f["path"] == p for f in files) for p in ORIG), (
        "нет форка Аспро в site/"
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
