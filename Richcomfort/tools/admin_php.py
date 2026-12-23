"""Выполнить PHP-файл в «Командной PHP-строке» админки richcomfort.ru.

Логин/пароль админки берутся из ../Без названия.docx, в вывод не попадают.
Запуск: python3 -I admin_php.py файл.php [ключ=значение ...]
Подстановки {{ключ}} в PHP — чтобы секреты не лежали в файле.
"""

import base64
import http.cookiejar
import re
import subprocess
import sys
import urllib.parse
import urllib.request
from pathlib import Path

BASE = "https://richcomfort.ru"
DOCX = Path(__file__).resolve().parent.parent / "Без названия.docx"


def admin_creds():
    txt = subprocess.run(
        ["textutil", "-convert", "txt", "-stdout", str(DOCX)],
        capture_output=True,
        text=True,
        check=True,
    ).stdout
    # в docx без подписей: строка с адресом /bitrix, следом логин и пароль
    lines = [l.strip() for l in txt.split("\n")]
    i = next(i for i, l in enumerate(lines) if l.startswith(BASE + "/bitrix"))
    return lines[i + 1], lines[i + 2]


def main():
    php = Path(sys.argv[1]).read_text(encoding="utf-8")
    for kv in sys.argv[2:]:
        k, v = kv.split("=", 1)
        # КЛЮЧ=@файл — содержимое файла в base64 (фото не влезают в argv)
        if v.startswith("@"):
            v = base64.b64encode(Path(v[1:]).read_bytes()).decode()
        php = php.replace("{{" + k + "}}", v)
    php = re.sub(r"^\s*<\?php\s*", "", php)

    jar = http.cookiejar.CookieJar()
    op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
    op.addheaders = [("User-Agent", "Mozilla/5.0")]

    def post(url, data):
        return (
            op.open(BASE + url, urllib.parse.urlencode(data).encode(), timeout=120)
            .read()
            .decode("utf-8", "replace")
        )

    login, pw = admin_creds()
    post(
        "/bitrix/admin/index.php?login=yes",
        {
            "AUTH_FORM": "Y",
            "TYPE": "AUTH",
            "USER_LOGIN": login,
            "USER_PASSWORD": pw,
            "Login": "Войти",
        },
    )
    page = (
        op.open(BASE + "/bitrix/admin/", timeout=120).read().decode("utf-8", "replace")
    )
    m = re.search(r"'bitrix_sessid'\s*:\s*'([0-9a-f]+)'", page)
    if not m or "USER_PASSWORD" in page:
        sys.exit("Вход в админку не удался (неверный пароль, капча или нет прав)")

    out = post(
        "/bitrix/admin/php_command_line.php?lang=ru&mode=frame&sessid=" + m.group(1),
        {"query": php, "result_as_text": "y", "ajax": "y"},
    )
    text = re.sub(r"<[^>]+>", "", out)
    print(re.sub(r"\n\s*\n+", "\n", text).strip()[:500000])


if __name__ == "__main__":
    main()
