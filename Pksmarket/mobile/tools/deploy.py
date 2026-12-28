"""Выкладка мобильной версии на pksmarket.ru через бридж.

python3 deploy.py [часть пути ...]   — без аргументов все файлы из mobile/site.
Файл пишется, только если на сайте лежит то, что ожидаем: копия до работ (резерв) или наша прошлая выкладка
(deployed.json). Кто-то поправил на бою — файл пропускается с предупреждением. Шрифт (бинарный) — отдельно, put_font.
"""

import hashlib
import json
import os
import subprocess
import sys
from pathlib import Path

HERE = Path(__file__).resolve().parent
SITE = HERE.parent / "site"
BRIDGE = HERE.parents[2] / "bitrix_bridge_cursor_compiled"
BACKUP = Path.home() / "Documents/Sites/pksmarket-backup-20261228/code"
STATE = HERE / "deployed.json"
state = json.loads(STATE.read_text()) if STATE.exists() else {}
env = dict(os.environ)
for line in (BRIDGE / ".env.pksmarket").read_text().splitlines():
    if "=" in line and not line.startswith("#"):
        k, v = line.split("=", 1)
        env[k.strip()] = v.strip().strip("\"'")


def bridge(*args):
    r = subprocess.run(
        [sys.executable, "tools/bitrix_bridge_client.py", *args],
        cwd=BRIDGE,
        env=env,
        capture_output=True,
        text=True,
        check=False,
    )
    try:
        d = json.loads(r.stdout)
        return d.get("data") or d
    except ValueError:
        return {"error": (r.stdout + r.stderr).strip()[-400:]}


def put_font(path):
    data = path.read_bytes()
    php = (
        "<?php\n$p = $_SERVER['DOCUMENT_ROOT'] . '/local/templates/pks/mob/"
        + path.name
        + f"';\necho file_put_contents($p, hex2bin('{data.hex()}')), ' ', hash_file('sha256', $p), \"\\n\";\n"
    )
    tmp = Path("/tmp/pks-font.php")
    tmp.write_text(php)
    r = subprocess.run(
        [sys.executable, "tools/run_php_once.py", ".env.pksmarket", "pks", str(tmp)],
        cwd=BRIDGE,
        capture_output=True,
        text=True,
        check=False,
    )
    ok = hashlib.sha256(data).hexdigest() in r.stdout
    print("OK  " if ok else "FAIL", path.name, "" if ok else r.stdout + r.stderr)


files = sorted(p for p in SITE.rglob("*") if p.is_file())
# сначала новые файлы (сами по себе ни на что не влияют), потом шаблоны сайта, header.php — последним
files.sort(
    key=lambda p: (
        (BACKUP / p.relative_to(SITE)).exists(),
        p.name in ("footer.php", "header.php"),
        p.name == "header.php",
    )
)
bad = 0
for p in files:
    rel = p.relative_to(SITE).as_posix()
    if sys.argv[1:] and not any(a in rel for a in sys.argv[1:]):
        continue
    if p.suffix == ".woff2":
        put_font(p)
        continue
    new = hashlib.sha256(p.read_bytes()).hexdigest()
    cur = bridge("file-get", "/" + rel)
    content = cur.get("content")
    if content is None:
        if (
            "error" in cur
            and "найден" not in str(cur)
            and "not found" not in str(cur).lower()
        ):
            print("FAIL", rel, cur)
            bad += 1
            break
        args = ["--create-dirs"]
    else:
        have = hashlib.sha256(content.encode()).hexdigest()
        if have == new:
            print("same", rel)
            state[rel] = new
            continue
        old = BACKUP / rel
        known = {state.get(rel)}
        if old.exists():
            known.add(hashlib.sha256(old.read_bytes()).hexdigest())
        if have not in known:
            print("SKIP на сайте другая версия, чем ожидали:", rel)
            bad += 1
            continue
        args = ["--expected-hash", cur["hash"]]
    res = bridge("file-patch", "/" + rel, str(p), *args)
    if "error" in res or not res.get("operation_id"):
        print("FAIL", rel, res)
        bad += 1
        break
    state[rel] = new
    print("OK  ", rel, res["operation_id"])
STATE.write_text(json.dumps(state, indent=1, sort_keys=True))
sys.exit(1 if bad else 0)
