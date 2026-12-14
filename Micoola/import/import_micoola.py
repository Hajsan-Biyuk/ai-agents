"""Импорт ремней из Micoola/*.xlsx в каталог micoola.ru (инфоблок 2) через бридж.

python3 import_micoola.py --dry            # только собрать и проверить строки
python3 import_micoola.py --only 3PK1040   # один артикул (проба)
python3 import_micoola.py                  # всё, пачками по --batch
python3 import_micoola.py --file 04        # только файлы с этим началом имени (проверки дублей — по всем)
Повторный запуск безопасен: товар ищется по коду 1С, затем по артикулу внутри раздела бренда.
"""

import argparse
import base64
import collections
import glob
import json
import os
import subprocess
import sys

import openpyxl

HERE = os.path.dirname(os.path.abspath(__file__))
BRIDGE = os.path.join(HERE, "..", "..", "bitrix_bridge_cursor_compiled")

# Коды разделов TOYOPOWER — как на polyana.ru; у GLOBELT/TRIALLI там разделов нет, коды по тому же принципу.
ROOTS = {
    "Ремни TOYOPOWER": ("remni-toyopower", "_toy"),
    "Ремни GLOBELT": ("remni-globelt", "_glb"),
    "Ремни TRIALLI": ("remni-trialli", "_tri"),
}
SUBS = {
    "Поликлиновой": "poliklinovoy",
    "Клиновой ремень": "klinovoy",
    "Вентиляторный": "ventilyatornyy",
    "Узкий клиновой": "uzkiy-klinovoy",
    "Многоручьевой": "mnogoruchevoy",
    "Вариаторный": "variatornyy",
    "Ремни ГРМ": "remni-grm",
    "Комплекты ГРМ": "komplekty-grm",
    "Приводные гладкие": "privodnye-gladkie",
    "Приводные зубчатые": "privodnye-zubchatye",
    "Шестигранный": "shestigrannyy",
}
MEASURE = {"шт.": 5, "компл.": 19}


def rows():
    for f in sorted(glob.glob(os.path.join(HERE, "..", "*.xlsx"))):
        ws = openpyxl.load_workbook(f, read_only=True, data_only=True)[
            "Карточки товаров"
        ]
        it = (
            r
            for r in ws.iter_rows(values_only=True)
            if any(c not in (None, "") for c in r)
        )
        head = next(it)
        for r in it:
            yield dict(zip(head, r), _file=os.path.basename(f))


def item(r):
    root_name = r["Раздел каталога"]
    root_code, suffix = ROOTS[root_name]
    path = [{"name": root_name, "code": root_code}]
    if r["Подраздел каталога"]:
        path.append(
            {
                "name": r["Подраздел каталога"],
                "code": SUBS[r["Подраздел каталога"]] + suffix,
            }
        )
    price = float(r["Цена для клиента, ₽ (с НДС)"])
    assert price > 0 and r["URL (ЧПУ)"] and r["Артикул основной"], r
    return {
        "file": r["_file"],
        "path": path,
        "name": str(r["Название карточки (H1)"]).strip(),
        "code": r["URL (ЧПУ)"],
        "xml_id": r["Код 1С"],
        "art": str(r["Артикул основной"]).strip(),
        "art_full": str(
            r["Артикул полный (с аналогами)"] or r["Артикул основной"]
        ).strip(),
        "desc": str(r["Описание для карточки"] or "").strip(),
        "barcode": str(r["Штрихкод EAN13"] or ""),
        "price": round(price, 2),
        "qty": int(r["Остаток"] or 0),
        "measure": MEASURE[r["Ед. изм."]],
        # shortcut: «Вес по прайсу» без единиц, считаем кг (ремень 3PK1040 = 0.06) → граммы для Битрикса
        "weight": round(float(r["Вес по прайсу"] or 0) * 1000),
        "photo": r["URL фото для скачивания"] or "",
    }


def run(batch):
    with open(os.path.join(HERE, "import.php"), encoding="utf-8") as f:
        php = f.read()
    payload = base64.b64encode(json.dumps(batch, ensure_ascii=False).encode()).decode()
    src = os.path.join("/tmp", "mic_batch.php")
    with open(src, "w", encoding="utf-8") as f:
        f.write(php.replace("__DATA__", payload))
    cmd = [sys.executable, "tools/run_php_once.py", ".env.micoola", "vekko", src]
    out = subprocess.run(cmd, check=False, cwd=BRIDGE, capture_output=True, text=True)
    return out.stdout + out.stderr


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--dry", action="store_true")
    ap.add_argument("--only", nargs="*")
    ap.add_argument("--file", help="начало имени xlsx, напр. 04")
    ap.add_argument("--batch", type=int, default=60)
    ap.add_argument("--start", type=int, default=0, help="с какой позиции продолжить")
    a = ap.parse_args()

    items = [item(r) for r in rows()]
    # 5 пар разных ремней TOYOPOWER с одним артикулом (A53, AVX13x1090…): их ищем только по коду 1С
    per_brand = collections.Counter((i["path"][0]["code"], i["art"]) for i in items)
    for i in items:
        i["art_unique"] = per_brand[(i["path"][0]["code"], i["art"])] == 1
    assert len({i["xml_id"] for i in items}) == len(items), "дубль кода 1С"
    assert len({i["code"] for i in items}) == len(items), "дубль ЧПУ"
    if a.file:
        items = [i for i in items if i["file"].startswith(a.file)]
    if a.only:
        items = [i for i in items if i["art"] in a.only]
    print(
        len(items),
        "карточек,",
        sum(1 for i in items if i["photo"]),
        "с фото",
        flush=True,
    )
    if a.dry:
        print(json.dumps(items[:2], ensure_ascii=False, indent=1))
        return
    for n in range(a.start, len(items), a.batch):
        print(f"--- {n}..{min(n + a.batch, len(items))}", flush=True)
        print(run(items[n : n + a.batch]).strip(), flush=True)


if __name__ == "__main__":
    main()
