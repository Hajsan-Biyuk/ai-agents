"""Собрать разовый PHP обновления посадочной Брит под макет Figma 182:103 (bitrix/update-landing-brit-figma.php).
python3 tests/build-brit-figma.py 1 /tmp/out.php — тексты + фон первого экрана и формы;
python3 tests/build-brit-figma.py 2 /tmp/out.php — картинки блоков, линейки и объектов.
Картинки — _figma/brit/web (ужатые из макета), тексты — из _figma/brit/node.json."""

import base64
import json
import os
import sys
from pathlib import Path

here = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
web = os.path.join(here, "_figma", "brit", "web")
batch, out = sys.argv[1], sys.argv[2]

S0, S1, S2, S3, A3, A5 = (
    "step-0-c59dda.jpg",
    "step-1-36b730.jpg",
    "step-2-af494e.jpg",
    "step-3-7c220f.jpg",
    "advantage-3-28ecce.jpg",
    "advantage-5-c89831.jpg",
)
APP = [
    "application-0-0c6626.jpg",
    "application-1-f22767.jpg",
    "application-2-ad9519.jpg",
    "application-3-1f5ded.jpg",
    "application-4-b1af47.jpg",
    "application-5-97d428.jpg",
]
REASON = [
    "reason-0-9d4b82.jpg",
    "reason-1-a27d3f.jpg",
    "reason-2-483f6e.jpg",
    "reason-3-6aecf6.jpg",
    "reason-4-c48d03.jpg",
    "reason-5-99cba1.jpg",
]
PRODUCT = [
    "product-0-38917d.jpg",
    "product-1-0e6dbd.jpg",
    "product-2-4a3d2b.jpg",
    "product-3-e0689d.jpg",
    "product-4-118164.jpg",
    "product-5-46458f.jpg",
    "product-6-f7d2b8.jpg",
    "product-7-210590.jpg",
    "product-8-d57e49.jpg",
]
LINE = [
    "Брит Премиум",
    "Брит Бизнес",
    "Брит Стандарт",
    "Брит Практик",
    "Брит Базис",
    "Брит Мост",
    "Брит Метро",
    "Брит Адгезив",
    "Спецмарки",
]

if batch == "1":
    tasks = [
        ["prop", "HERO_IMAGE", 0, "brit-hero.jpg"],
        ["prop", "FORM_IMAGE", 0, "brit-form.jpg"],
    ]
    doc = json.loads(Path(here, "_figma", "brit", "node.json").read_text())["nodes"][
        "182:103"
    ]["document"]
    nodes = {}

    def walk(n):
        nodes[n["id"]] = n
        for c in n.get("children", []):
            walk(c)

    walk(doc)
    chars = lambda i: nodes[i]["characters"].replace(" ", " ").strip()
    texts = {
        "badge": "Газпромнефть — Битумные материалы · для подрядчиков и застройщиков",
        "hero_list": [
            l.lstrip("✓").strip() for l in chars("182:135").split("\n") if l.strip()
        ],
        "step3": chars("183:132"),
        "types4": chars("183:251"),
        "spec": chars("183:380"),
        "stats3": chars("182:153"),
        "us5": chars("183:299"),
        "faq": [
            chars(f"I{i};133:39")
            for i in ("184:109", "184:119", "184:129", "184:139", "184:149", "184:159")
        ],
    }
    assert len(texts["hero_list"]) == 4 and len(texts["faq"]) == 6
else:
    tasks = [["sec", "steps", i, f] for i, f in enumerate([S0, S1, S2, S3])]
    tasks += [["sec", "why", i, f] for i, f in enumerate(REASON)]
    tasks += [["sec", "types", i, f] for i, f in enumerate(APP)]
    tasks += [["sec", "us", i, f] for i, f in enumerate([S0, S2, S1, A3, S3, A5])]
    tasks += [["sec", "process", i, f] for i, f in enumerate([S0, S2, S1, A3, S3])]
    tasks += [["line", n, 0, f] for n, f in zip(LINE, PRODUCT)]
    tasks += [["obj", "", i, f] for i, f in enumerate([APP[0], APP[2], APP[3]])]
    texts = None

files = {t[3]: base64.b64encode(Path(web, t[3]).read_bytes()).decode() for t in tasks}
data = base64.b64encode(
    json.dumps(
        {"files": files, "tasks": tasks, "texts": texts}, ensure_ascii=False
    ).encode()
).decode()
php = Path(here, "bitrix", "update-landing-brit-figma.php").read_text(encoding="utf-8")
assert php.count("__DATA__") == 1
Path(out).write_text(php.replace("__DATA__", data), encoding="utf-8")
print(batch, "tasks", len(tasks), "files", len(files), "bytes", len(data))
if texts:
    print(json.dumps(texts, ensure_ascii=False, indent=1))
