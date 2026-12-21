# разовый PHP на kub1000.ru: залить под случайным именем с ключом, вызвать, сразу удалить
# python3 Kubi/tools/run_once.py Kubi/tools/forms_test_mail.php [go=add]
import base64
import secrets
import sys
import urllib.request
from pathlib import Path

import paramiko

src, query = sys.argv[1], (sys.argv[2] if len(sys.argv) > 2 else "")
env = dict(
    l.strip().split("=", 1)
    for l in Path("Attikarus/.env.sftp").read_text().splitlines()
    if "=" in l
)
key = secrets.token_hex(16)
name = "zt_" + secrets.token_hex(8) + ".php"
remote = "kub1000.ru/public_html/" + name
code = Path(src).read_text(encoding="utf-8")
assert "__KEY__" in code
# пароль ящика — в тело файла (не в URL: попал бы в журнал сервера)
if "__SMTP_USER__" in code:
    smtp = dict(
        l.strip().split("=", 1)
        for l in Path("Kubi/.env.smtp").read_text().splitlines()
        if "=" in l
    )
    code = code.replace("__SMTP_USER__", smtp["KUB_SMTP_USER"].strip()).replace(
        "__SMTP_PASS_B64__",
        base64.b64encode(smtp["KUB_SMTP_PASS"].strip().encode()).decode(),
    )
t = paramiko.Transport((env["SFTP_HOST"], 22))
t.connect(username=env["SFTP_USER"], password=env["SFTP_PASS"])
s = paramiko.SFTPClient.from_transport(t)
try:
    s.stat(remote)
    sys.exit("exists: " + remote)
except OSError:
    pass
with s.open(remote, "w") as f:
    f.write(code.replace("__KEY__", key))
try:
    url = f"https://kub1000.ru/{name}?k={key}" + ("&" + query if query else "")
    req = urllib.request.Request(url, headers={"User-Agent": "Mozilla/5.0 sheer-check"})
    try:
        print(urllib.request.urlopen(req, timeout=60).read().decode("utf-8", "replace"))
    except urllib.error.HTTPError as e:
        print("HTTP", e.code, e.read().decode("utf-8", "replace")[:3000])
finally:
    s.remove(remote)
    print("removed", name)
    t.close()
