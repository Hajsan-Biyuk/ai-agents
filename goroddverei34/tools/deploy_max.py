"""Выкладка на goroddverei34.ru через run_php_once бриджа (папка /include).

python3 -I goroddverei34/tools/deploy_max.py [thanks|legal|forms] [--dry]
  без набора — заказы и источник в MAX (max_leads.php) + страница /thanks/ (backup/2026-12-16-max);
  thanks — «Спасибо» с составом заказа после корзины и «1 клика» (backup/2026-12-16-thanks);
  legal — политика, согласие, текст галочки форм, подвал (backup/2026-12-16-legal);
          окно cookie — tools/cookie_popup.sh;
  forms — видимая галочка согласия в формах Аспро и в заказе, подвал без чужой ссылки
          (backup/2026-12-16-forms); адрес/индекс и оферта — tools/pickup_offer.sh.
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
    "legal": [
        "/privacy-policy/index.php",
        "/soglasie-na-obrabotku-personalnyh-dannyh/index.php",
        "/include/licenses_detail.php",
        "/include/footer/confidentiality.php",
        "/include/footer/copy.php",
        "/include/auth_phone_licenses_text.php",
        "/include/licenses_text.php",  # последним: ссылки галочки на новые страницы
    ],
    "forms": [
        *[
            f"/bitrix/templates/{t}/components/bitrix/{p}"
            for t in ("aspro-premier-gd", "aspro-premier-mobile-gd")
            for p in (
                "form.result.new/popup/template.php",
                "form.result.new/inline/template.php",
                "subscribe.edit/popup/subscribe.php",
                "subscribe.edit/footer/setting.php",
                "subscribe.edit/footer_compact/setting.php",
                "main.register/main/template.php",
                "catalog.comments/popup/aspro/blog.post.comment.premier/popup/template.php",
            )
        ],
        "/bitrix/templates/aspro-premier-gd/css/custom.css",
        "/bitrix/templates/aspro-premier-mobile-gd/css/custom.css",
        "/include/footer/bottom_text.php",
        "/local/js/gd-order-consent.js",
        "/local/php_interface/gd_thanks.php",  # последним: подключает gd-order-consent.js
    ],
}
SET = next((s for s in ("thanks", "legal", "forms") if s in sys.argv), "max")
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
        # уже выложенная версия (последний коммит) — чтобы можно было перезалить правку
        head = subprocess.run(
            ["git", "show", "HEAD:goroddverei34/" + p.lstrip("/")],
            cwd=ROOT,
            capture_output=True,
            check=False,  # нового файла в HEAD нет — это не ошибка
        )
        files.append(
            {
                "path": p,
                "b64": b64(data),
                "md5": hashlib.md5(data).hexdigest(),
                "orig_md5": hashlib.md5(orig_data).hexdigest()
                if orig_data is not None
                else None,
                "prev_md5": hashlib.md5(head.stdout).hexdigest()
                if head.returncode == 0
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
