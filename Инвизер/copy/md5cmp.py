"""Сравнение stage/src.md5 и stage/dst.md5. Свои у теста файлы перечислены в OWN."""

import sys
from pathlib import Path

OWN = {
    "./wp-config.php",
    "./.htaccess",
    "./index.beget-stub.php",
    "./wp-content/mu-plugins/inv-test-guard.php",
}


def read(f):
    text = f.read_text(encoding="utf-8", errors="surrogateescape")
    return {p: m for m, p in (x.split("  ", 1) for x in text.splitlines())}


stage = Path(sys.argv[1])
s, d = read(stage / "src.md5"), read(stage / "dst.md5")
miss = [p for p in s if p not in d and p not in OWN]
diff = [p for p in s if p in d and s[p] != d[p] and p not in OWN]
extra = [p for p in d if p not in s and p not in OWN]
print(
    f"бой {len(s)}, тест {len(d)}; нет на тесте {len(miss)}, отличаются {len(diff)}, лишние {len(extra)}"
)
for name, items in (("нет", miss), ("отличается", diff), ("лишний", extra)):
    for p in items[:15]:
        print(name, p)
(stage / "need.list").write_text(
    "".join(p[2:] + "\n" for p in miss + diff),
    encoding="utf-8",
    errors="surrogateescape",
)
