"""Разовый импорт 10 новых товаров «Центра сантехники» на показ заказчику (30.12).

python3 build10.py dry            — собрать, конвертировать, dry-run на сайте (без записи)
python3 build10.py apply ART ...  — записать на сайт только эти артикулы (с фото)
"""

import html
import json
import re
import sys
from pathlib import Path

sys.path.insert(0, ".")
from convert import convert_supplier  # noqa: E402
from raw_utils import FLAT_COLUMNS, normalize_article, write_flat_excel  # noqa: E402
from run_import import load_config, post_batch, send_all  # noqa: E402

WORK = Path("data/new10")
ROWS = Path("data/santehcentr_api/new10_rows.json")
PATHS = {
    "482560565": "Сантехника///Смесители///Для раковины-чаши",
    "27256400": "Сантехника///Душевая программа и комплектующие///Душевые системы",
    "1A169201AM010": "Сантехника///Мебель для ванных комнат///Тумбы с раковиной",
    "1A187102LBPS0": "Сантехника///Мебель для ванных комнат///Зеркала",
    "AZ-L47-90-BGL-CL": "Сантехника///Душевые двери, ограждения, боксы///Душевые уголки",
    "ZZ0004": "Сантехника///Унитазы, биде, писсуары///Унитазы///Подвесные унитазы",
    "8.1842.0.000.112.1": "Сантехника///Раковины///Раковины-чаши",
    "Z.RU93.0.784.8": "Сантехника///Ванны и комплектующие///Ванны///Акриловые ванны",
    "1.3815.9.S00.00B.2": "Сантехника///Инсталляции///Инсталляции с унитазом (Комплект)",
    "CS-W02B-70": "Сантехника///Душевые двери, ограждения, боксы///Душевые неподвижные перегородки",
}
# совпадают по имени со свойствами сайта, но это не характеристики товара
SKIP = {
    "id поста блога для комментариев",
    "бренд",
    "в наличии",
    "максимальная цена",
    "минимальная цена",
    "наши предложения",
    "похожие товары",
    "серия",
}
RENAME = {"Страна": "Страна производства"}
CM_TO_MM = {
    "Высота, см": "Высота, мм",
    "Ширина, см": "Ширина, мм",
    "Длина, см": "Длина, мм",
    "Глубина, см": "Глубина, мм",
    "Длина (Глубина), см": "Глубина, мм",
}
PROP_NAMES = set(
    json.loads(
        Path(sys.argv[0]).with_name("_tmp_props.json").read_text(encoding="utf-8")
    )
)


def text(value: str) -> str:
    return html.unescape(" ".join(str(value or "").split()))


def description(value: str) -> str:
    s = re.sub(r"<br\s*/?>|</p>|</li>|</div>", "\n", str(value or ""), flags=re.I)
    s = re.sub(r"<li[^>]*>", "— ", s, flags=re.I)
    s = html.unescape(re.sub(r"<[^>]+>", "", s))
    lines = [" ".join(line.split()) for line in s.split("\n")]
    return re.sub(r"\n{3,}", "\n\n", "\n".join(lines)).strip()


def mm(value: str) -> str:
    n = float(str(value).replace(",", ".")) * 10
    return str(int(round(n))) if abs(n - round(n)) < 0.05 else f"{n:.1f}"


def build_row(article: str, item: dict) -> dict:
    r = item["row"]
    qty = (item.get("stock_unescaped") or [0])[0]
    photos = []
    for u in [r.get("DETAIL_PICTURE_URL", "")] + (r.get("PICTURE_URLS") or "").split(
        ","
    ):
        u = u.strip()
        if u and u not in photos:
            photos.append(u)
    row = {
        "Артикул": article,
        "Бренд": text(r.get("BREND")),
        "Наименование": text(r.get("NAME")),
        "Цена, руб.": item["rrc"],
        "В наличии": "Да" if qty > 0 else "Нет",
        "Количество": 500 if qty > 0 else 0,
        "Путь": PATHS[article],
        "Описание": description(r.get("DETAIL_TEXT")),
        "Коллекция": text(r.get("Серия")),
    }
    for i, u in enumerate(photos[:10]):
        row["Фото" if i == 0 else f"Фото{i + 1}"] = u
    for col, val in r.items():
        name = col.strip()
        if name in CM_TO_MM:
            target = CM_TO_MM[name]
            if target not in row:
                try:
                    row[target] = mm(val)
                except ValueError:
                    pass
            continue
        name = RENAME.get(name, name)
        key = name.casefold()
        if key in SKIP or key not in PROP_NAMES or name in row:
            continue
        row[name] = text(val).replace("#", ", ")
    return row


def dry() -> None:
    items = json.loads(ROWS.read_text(encoding="utf-8"))
    assert sorted(items) == sorted(PATHS), "набор товаров не совпал"
    rows = [build_row(a, items[a]) for a in PATHS]
    WORK.mkdir(parents=True, exist_ok=True)
    for old in WORK.glob("*"):
        old.unlink()
    extra = sorted({k for r in rows for k in r} - set(FLAT_COLUMNS))
    write_flat_excel(rows, WORK / "santehcentr_new10.xlsx", FLAT_COLUMNS + extra)
    conv = convert_supplier("santehcentr", files_dir=str(WORK), out_dir=str(WORK))
    products = conv["products"]
    print(
        f"convert: {len(products)} товаров, ошибок {len(conv['errors'])}, разделы-неизвестные {conv['unknown_categories']}"
    )
    for e in conv["errors"]:
        print("  ERR", e)
    (WORK / "products.json").write_text(
        json.dumps(products, ensure_ascii=False, indent=1), encoding="utf-8"
    )
    for p in products:
        print(
            f"  {p.get('article', '?'):<20} {p.get('type')} price={p.get('price_retail')} qty={p.get('quantity')} "
            f"stock={p.get('in_stock')} sec={p.get('sections')} photos={len(p.get('photos') or [])} "
            f"attrs={len(p.get('attributes') or {})} | {str(p.get('name'))[:70]}"
        )
    config = load_config()
    r = post_batch(
        config, products, dry_run=True, with_photos=False, update_mode="prices_only"
    )
    print(
        "dry-run сайта:",
        json.dumps(
            {k: v for k, v in r.items() if k not in ("log", "items")},
            ensure_ascii=False,
        )[:1500],
    )
    for line in (r.get("log") or [])[:80]:
        print("  log:", str(line)[:220])


def apply(articles: list[str]) -> None:
    products = json.loads((WORK / "products.json").read_text(encoding="utf-8"))
    sel = [p for p in products if p.get("article") in articles]
    assert len(sel) == len(articles), f"нашлось {len(sel)} из {len(articles)}"
    log: list[str] = []
    res = send_all(
        load_config(),
        sel,
        dry_run=False,
        with_photos=True,
        log=log,
        supplier="santehcentr",
        phase="new10",
        batch_size=5,
        update_mode="prices_only",
    )
    print(
        json.dumps({k: v for k, v in res.items() if k != "errors"}, ensure_ascii=False)
    )
    for e in res["errors"]:
        print("  ERR", e)
    print("\n".join(log))


if __name__ == "__main__":
    if sys.argv[1] == "dry":
        dry()
    elif sys.argv[1] == "apply":
        apply([normalize_article(a) for a in sys.argv[2:]])
