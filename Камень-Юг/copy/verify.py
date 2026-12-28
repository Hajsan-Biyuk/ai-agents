"""Сверка файлов боя (stage/src.md5) с официальными суммами wordpress.org. Запуск: python3 -I verify.py stage"""

import concurrent.futures as cf
import json
import re
import subprocess
import sys
from pathlib import Path

stage = Path(sys.argv[1])
have = {}
for line in (stage / "src.md5").read_text().splitlines():
    md5, path = line.split(None, 1)
    have[path.removeprefix("./")] = md5


def fetch(url):
    r = subprocess.run(
        ["curl", "-sfL", "-m", "40", url], check=False, capture_output=True
    )
    return json.loads(r.stdout) if r.returncode == 0 and r.stdout else None


def compare(name, prefix, sums, scope):
    if not sums:
        return f"{name}: официальных сумм нет — проверять вручную"
    bad = [
        p for p, m in sums.items() if prefix + p in have and have[prefix + p] not in m
    ]
    miss = [p for p in sums if prefix + p not in have]
    extra = [p for p in have if scope(p) and p.removeprefix(prefix) not in sums]
    return (
        f"{name}: в эталоне {len(sums)}, изменено {len(bad)}, нет {len(miss)}, лишних {len(extra)}"
        + "".join(f"\n   ИЗМЕНЁН {p}" for p in bad[:15])
        + "".join(f"\n   НЕТ {p}" for p in miss[:8])
        + "".join(f"\n   ЛИШНИЙ {p}" for p in extra[:15])
    )


def core():
    for loc in ("ru_RU", "en_US"):
        j = fetch(
            f"https://api.wordpress.org/core/checksums/1.0/?version=7.2&locale={loc}"
        )
        if j and j.get("checksums"):
            sums = {
                p: [m]
                for p, m in j["checksums"].items()
                if not p.startswith("wp-content/plugins")
            }
            themes = {
                p.split("/")[2]
                for p in sums
                if p.startswith("wp-content/themes/") and p.count("/") > 2
            }
            own = tuple(f"wp-content/themes/{t}/" for t in themes)
            return compare(
                f"ядро 7.2 {loc} (темы {sorted(themes)})",
                "",
                sums,
                lambda p, own=own: not p.startswith("wp-content/") or p.startswith(own),
            )
    return "ядро: суммы не получены"


def plugin(d):
    slug, main = d.name, None
    for f in sorted(d.glob("*.php")):
        head = f.read_text(errors="replace")[:8000]
        if "Plugin Name:" in head:
            main = re.search(r"^[ \t/*#@]*Version:\s*(\S+)", head, re.MULTILINE)
            break
    ver = main.group(1) if main else "?"
    j = fetch(f"https://downloads.wordpress.org/plugin-checksums/{slug}/{ver}.json")
    sums = (
        {
            p: (v["md5"] if isinstance(v["md5"], list) else [v["md5"]])
            for p, v in j["files"].items()
        }
        if j
        else None
    )
    pre = f"wp-content/plugins/{slug}/"
    return compare(f"{slug} {ver}", pre, sums, lambda p: p.startswith(pre))


dirs = [d for d in (stage / "site/wp-content/plugins").iterdir() if d.is_dir()]
with cf.ThreadPoolExecutor(8) as ex:
    jobs = [ex.submit(core)] + [ex.submit(plugin, d) for d in dirs]
    for j in jobs:
        print(j.result())
