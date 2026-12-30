"""Шаг 1 (30.12): строки «Контента», свежий остаток API (по названию, с раскодированием &quot;) и РРЦ для 10 товаров → data/santehcentr_api/new10_rows.json."""

import csv
import html
import io
import json
import sys
from pathlib import Path

import yaml

sys.path.insert(0, ".")
from raw_utils import normalize_article
from santehcentr_sync import fetch_price, fetch_stock, name_key, stock_total

PICK = [
    "482560565",
    "27256400",
    "1A169201AM010",
    "1A187102LBPS0",
    "AZ-L47-90-BGL-CL",
    "ZZ0004",
    "8.1842.0.000.112.1",
    "Z.RU93.0.784.8",
    "1.3815.9.S00.00B.2",
    "CS-W02B-70",
]
sc = yaml.safe_load(Path("config.yaml").read_text(encoding="utf-8"))["suppliers"][
    "santehcentr"
]
data = Path("data/santehcentr_api/content_2026-12-29.csv").read_bytes()
try:
    text = data.decode("utf-8-sig")
except UnicodeDecodeError:
    text = data.decode("cp1251")
csv.field_size_limit(1 << 30)
rows = {}
for r in csv.DictReader(io.StringIO(text, newline=""), delimiter=";"):
    a = normalize_article((r.get("Артикул полный") or "").strip())
    if a in PICK and a not in rows:
        rows[a] = {k: v for k, v in r.items() if k and (v or "").strip()}
stock = fetch_stock(sc)
by_name = {}
for it in stock.values():
    by_name.setdefault(name_key(it.get("NAME")), []).append(
        stock_total(it.get("STORES"))
    )
out = {}
for a in PICK:
    r = rows.get(a)
    if not r:
        out[a] = {"missing": True}
        continue
    raw, un = name_key(r["NAME"]), name_key(html.unescape(r["NAME"]))
    q_raw, q_un = by_name.get(raw), by_name.get(un)
    price = fetch_price(
        sc, {"code": r.get("Код", ""), "article_raw": r.get("Артикул полный", "")}
    )
    out[a] = {"stock_raw": q_raw, "stock_unescaped": q_un, "rrc": price, "row": r}
Path("data/santehcentr_api/new10_rows.json").write_text(
    json.dumps(out, ensure_ascii=False, indent=1), encoding="utf-8"
)
for a, v in out.items():
    if v.get("missing"):
        print(a, "НЕТ В КОНТЕНТЕ")
        continue
    print(
        f"{a:<20} rrc={v['rrc']} stock_raw={v['stock_raw']} stock_unesc={v['stock_unescaped']} cols={len(v['row'])}"
    )
