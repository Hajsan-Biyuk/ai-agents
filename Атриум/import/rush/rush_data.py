"""Rush: чтение строк Excel с 54-й и правки данных перед импортом (общая часть для проверки и импорта)."""

from __future__ import annotations

import html
import json
import re
import sys
from pathlib import Path

import openpyxl

IMPORT_DIR = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(IMPORT_DIR))
from convert import convert_file, load_profile

FIRST_ROW = 54
SHEET = "Арматура"
# кириллица, похожая на латиницу (в артикулах и «Cовременный»)
LAT = str.maketrans("АВСЕНКМОРТХаеорсхук", "ABCEHKMOPTXaeopcxyk")
CYR = str.maketrans("ABCEHKMOPTXaeopcx", "АВСЕНКМОРТХаеорсх")
# Новые коллекции — латиницей, как прежние 33 коллекции Rush («Gozo», «Thira»)
COLLECTION_FIX = {"PALM": "Palm", "Victoria": "VICTORIA"}
DROP = {
    "Товары в этой коллекции (не для заливки)",
    "Глубина, мм",
    "Кнопочное управление",
}
# колонка → название существующего свойства (иначе маппер создаст новое)
RENAME = {"Количество режимов струи душ лейки": "Количество режимов струи"}
# фото из файла 404 — галерея с карточки dk-club.com
PHOTO_OVERRIDE = json.loads(
    (Path(__file__).with_name("photo_override.json")).read_text(encoding="utf-8")
)


def fix_latin_token(s: str) -> str:
    """Токены с цифрами и латиницей (артикулы), в которые затесалась кириллица → латиница."""

    def fix(m: re.Match) -> str:
        w = m.group(0)
        if (
            re.search(r"\d", w)
            and re.search(r"[A-Za-z]", w)
            and re.search(r"[А-Яа-я]", w)
        ):
            return w.translate(LAT)
        return w

    return re.sub(r"[\w\-]+", fix, s)


def fix_cyr_word(s: str) -> str:
    """Русские слова с латинской буквой внутри («Cовременный») → кириллица."""

    def fix(m: re.Match) -> str:
        w = m.group(0)
        if (
            not re.search(r"\d", w)
            and re.search(r"[А-Яа-я]{2,}", w)
            and re.search(r"[A-Za-z]", w)
        ):
            return w.translate(CYR)
        return w

    return re.sub(r"\w+", fix, s)


def collection_name(raw: str) -> str:
    raw = re.sub(r"\s+", " ", (raw or "").strip())
    m = re.search(r"\(([A-Za-z][A-Za-z .\-]*)\)\s*$", raw)
    if m:  # «Маврикий (Mauritius)» → «Mauritius»
        raw = m.group(1).strip()
    return COLLECTION_FIX.get(raw, raw)


def clean_description(text: str) -> str:
    text = re.sub(r"<br\s*/?>", "\n", text or "", flags=re.IGNORECASE)
    text = html.unescape(re.sub(r"<[^>]+>", "", text)).replace("\xa0", " ")
    text = "\n".join(re.sub(r"[ \t]+", " ", line).strip() for line in text.splitlines())
    return re.sub(r"\n{3,}", "\n\n", text).strip()


def raw_rows(xlsx: Path) -> dict[str, dict]:
    ws = openpyxl.load_workbook(xlsx, data_only=True)[SHEET]
    hdr = [c.value for c in ws[1]]
    out = {}
    for r in ws.iter_rows(min_row=FIRST_ROW, values_only=True):
        if r[0]:
            out[str(r[0]).strip()] = dict(zip(hdr, r))
    return out


def load_products(xlsx: Path) -> list[dict]:
    profile, categories = load_profile("rush")
    errors: list = []
    unk_cat: dict = {}
    unk_col: set = set()
    rows = convert_file(
        xlsx, profile, categories, errors, unk_cat, unk_col, sheet_name=SHEET
    )
    raw = raw_rows(xlsx)
    rows = [p for p in rows if p["article"] in raw]
    if errors or unk_cat or len(rows) != len(raw):
        raise SystemExit(
            f"convert: errors={errors[:5]} unk_cat={unk_cat} rows={len(rows)}/{len(raw)}"
        )
    products = []
    for p in rows:
        r = raw[p["article"]]
        attrs = {}
        # только то, что есть в ячейках файла: нормализаторы RGW дописывают «Цвет» и размеры из названия
        for k, v in p["attributes"].items():
            if k in DROP or r.get(k) in (None, ""):
                continue
            key = "Цвет" if k.startswith("Цвет (") else RENAME.get(k, k)
            attrs[key] = fix_cyr_word(str(v).strip())
        article = fix_latin_token(p["article"])
        name = fix_latin_token(re.sub(r"\(\s*([^()]*?)\s*\)", r"(\1)", p["name"]))
        coll = collection_name(p["collection"])
        attrs["Коллекция"] = coll
        products.append(
            {
                **p,
                "type": "simple",
                "supplier": "rush",
                "article": article,
                "name": name,
                "brand": "Rush",
                "collection": "",  # пишем атрибутом «Коллекция» (PROP_1240), справочник HL 11 — отдельно
                "description": fix_latin_token(
                    clean_description(p.get("description") or "")
                ),
                "attributes": attrs,
                "photos": PHOTO_OVERRIDE.get(article, p["photos"]),
                "src_article": p["article"],
                "collection_name": coll,
            }
        )
    return products


if __name__ == "__main__":
    import collections

    ps = load_products(Path(sys.argv[1]))
    print(len(ps), collections.Counter(p["collection_name"] for p in ps))
    print([p["article"] for p in ps if p["article"] != p["src_article"]])
    print(collections.Counter(p["attributes"].get("Стиль") for p in ps))
    print(collections.Counter(p["attributes"].get("Цвет") for p in ps))
    x = next(p for p in ps if p["article"] == "SUS7335-61White")
    print(x["name"])
    print(x["description"][-300:])
    print(next(p for p in ps if p["article"].startswith("NE1735-11b"))["name"])
