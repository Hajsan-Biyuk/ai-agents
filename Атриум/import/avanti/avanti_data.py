"""Avanti / AllerBath: лист «Мебель, унитазы» из Avanti-AllerBath.xls (общая часть разведки и импорта)."""

from __future__ import annotations

import re
import sys
from pathlib import Path

import pandas as pd
import yaml

HERE = Path(__file__).resolve().parent
IMPORT_DIR = HERE.parent
sys.path.insert(0, str(IMPORT_DIR / "rush"))
from rush_data import LAT, clean_description, collection_name, fix_cyr_word

XLS = IMPORT_DIR / "data/inbox/avanti_2026-12-18/Avanti-AllerBath.xls"
SHEET = "Мебель, унитазы"
FIRST_NEW = 186  # строки Excel с 186-й — новые товары
EXTRA_NEW = {"A18945"}  # строка 179: на сайте нет, решение 18.12 — добавить
SKIP = {"A19167"}  # «AllerBath (в работе)», без цены — решение 18.12 — пропустить
ALIAS = {"A4279": "4279-AVANTI"}  # так записан на сайте
BRAND_ID = {"AVANTI": 20232, "AllerBath": 79902}

# не характеристики: служебные колонки, коллекция и фото — отдельно
NOT_ATTR = {
    "Бренд",
    "Артикул",
    "В наличии",
    "Количество",
    "Путь",
    "Наименование",
    "Коллекция",
    "Описание",
    "Цена, руб.",
}
PHOTO = re.compile(r"^Фото\d*$")
CATEGORIES = yaml.safe_load(
    (IMPORT_DIR / "suppliers/_categories_santekhnika.yaml").read_text(encoding="utf-8")
)


def cell(v) -> str:
    if v is None or (isinstance(v, float) and pd.isna(v)):
        return ""
    if isinstance(v, float) and v.is_integer():
        return str(int(v))
    return re.sub(r"\s+", " ", str(v)).strip()


def article(raw: str) -> str:
    # артикулы только латиница и цифры: «А19520» с русской А → A19520
    return raw.translate(LAT)


def rows() -> list[dict]:
    df = pd.read_excel(XLS, sheet_name=SHEET, dtype=object)
    out = []
    for i, r in df.iterrows():
        src = cell(r["Артикул"])
        if not src:
            continue
        art = article(src)
        price = cell(r["Цена, руб."])
        out.append(
            {
                "row": int(i) + 2,
                "src_article": src,
                "article": art,
                "site_article": ALIAS.get(art, art),
                "brand": cell(r["Бренд"]),
                "collection": collection_name(cell(r["Коллекция"])),
                # в файле 18805.600000000002 — до копеек
                "price": round(float(price), 2) if price else None,
                "path": cell(r["Путь"]),
                "name": cell(r["Наименование"]),
                "raw": {str(k).strip(): cell(v) for k, v in r.items()},
            }
        )
    return out


def is_new(r: dict) -> bool:
    return (r["row"] >= FIRST_NEW or r["article"] in EXTRA_NEW) and r[
        "article"
    ] not in SKIP


def product(r: dict, photos: list[str]) -> dict:
    """Карточка для AtriumImporter: характеристики только из непустых ячеек файла."""
    attrs = {}
    for k, v in r["raw"].items():
        if not v or k in NOT_ATTR or PHOTO.match(k):
            continue
        key = re.sub(r"\s*\(есть множественный выбор\)$", "", k)
        attrs[key] = fix_cyr_word(v)
    # «Коллекцию» импортёру не даём: маппер завёл бы значение списка до переименования старых (дубли) — её ставит этап collections
    sec = CATEGORIES.get(r["path"])
    if not sec:
        raise SystemExit(f"нет раздела для «{r['path']}» ({r['article']})")
    return {
        "type": "simple",
        "supplier": "allerbath",
        "article": r["article"],
        "brand": r["brand"],
        "name": fix_cyr_word(r["name"]),
        "price_retail": r["price"],
        "price_opt": None,
        "unit": "Штука",
        "in_stock": True,
        "quantity": 500,
        "sections": [sec],
        "sections_raw": [r["path"]],
        "collection": "",
        "description": clean_description(r["raw"].get("Описание", "")),
        "photos": photos,
        "attributes": attrs,
        "meta": {"source_file": XLS.name, "row": r["row"]},
    }


def photos_of(r: dict) -> list[str]:
    keys = sorted(
        (k for k in r["raw"] if PHOTO.match(k)), key=lambda k: int(k[4:] or 1)
    )
    return [r["raw"][k] for k in keys if r["raw"][k].startswith("http")]


if __name__ == "__main__":
    rs = rows()
    new = [r for r in rs if is_new(r)]
    assert len(rs) == 215 and len(new) == 32, (len(rs), len(new))
    assert all(re.fullmatch(r"[A-Za-z0-9\-]+", r["article"]) for r in rs)
    assert next(r for r in rs if r["src_article"] == "А19520")["article"] == "A19520"
    assert not [r for r in new if r["price"] is None]
    ps = [product(r, photos_of(r)) for r in new]
    print(
        len(rs),
        "строк,",
        len(new),
        "новых;",
        sorted({p["sections"][0][-1] for p in ps}),
    )
    print(ps[0]["attributes"], ps[0]["photos"][:2], sep="\n")
