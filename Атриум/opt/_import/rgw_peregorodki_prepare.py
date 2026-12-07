"""Файл RGW «Душевые перегородки» (п.30, 07.12) → rgw_peregorodki_data.json для rgw_run.py.
python3 rgw_peregorodki_prepare.py XLSX SECTION_ITEMS.json  (товары раздела 1156 с сервера: {"items":[{ID,NAME,ACTIVE}]})
Названия в файле — заглушки («Душевая перегородка RGW WA-002» у 15 строк): дописываем размер, стекло, профиль."""

import json
import re
import sys

import openpyxl

COLS = {  # колонка файла → свойство ИБ 80
    "Толщина полотна, мм": "TOLSHCHINA_POLOTNA_MM",
    "Форма": "FORMA",
    "Стиль": "STIL",
    "Исполнение полотна": "ISPOLNENIE_POLOTNA",
    "Ширина, мм": "SHIRINA_MM",
    "Размеры с диапазоном регулировок, мм": "RAZMERY_S_DIAPAZONOM_REGULIROVOK_MM",
    "Цвет профиля": "TSVET_PROFILYA",
    "Поверхность профиля": "POVERKHNOST_PROFILYA",
    "Особенности": "OSOBENNOSTI",
    "Высота, мм": "VYSOTA_MM",
    "Класс защиты герметичности": "KLASS_ZASHCHITY_GERMETICHNOSTI",
    "Конструкция дверей": "KONSTRUKTSIYA_DVEREY",
    'Покрытие "анти капля"': "POKRYTIE_ANTI_KAPLYA",
    "Регулируемый профиль": "REGULIRUEMYY_PROFIL",
    "Ресурс эксплуатации": "RESURS_EKSPLUATATSII",
    "Коллекция": "KOLLEKTSIYA_1",
    "Страна производства": "STRANA_PROIZVODSTVA",
    "Гарантия": "GARANTIYA_1",
    "Материал профиля": "MATERIAL_PROFILYA",
}
NUM = {"TOLSHCHINA_POLOTNA_MM", "SHIRINA_MM", "VYSOTA_MM"}
VALUE_FIX = {("POVERKHNOST_PROFILYA", "Брашированая"): "Брашированная"}  # как у дверей
# в 1С два товара с этим артикулом в названии — берём тот, у которого модель и цвет как в файле
DUP_PICK = {"351001011-11": 81286, "35101290-84": 84222}
GLASS = {
    "Прозрачное": "прозрачное стекло",
    "Матовое-Сатинат": "матовое стекло",
    "Тонированное": "тонированное стекло",
    "Рисунок - черный принт": "стекло с черным принтом",
    "Cora (Кора)": "стекло Cora",
    "Рельефное": "рельефное стекло",
    "Лёд": "стекло «Лёд»",
}


def make_name(base, p):
    size = str(p["SHIRINA_MM"]) + (f"x{p['VYSOTA_MM']}" if "VYSOTA_MM" in p else "")
    return f"{base.strip()} {size}, {GLASS[p['ISPOLNENIE_POLOTNA']]} {p['TOLSHCHINA_POLOTNA_MM']} мм, профиль {p['TSVET_PROFILYA'].lower()}"


def main(xlsx, items_file):
    ws = openpyxl.load_workbook(xlsx, data_only=True).active
    rows = list(ws.iter_rows(values_only=True))
    head = rows[0]
    with open(items_file) as f:
        items = json.load(f)["items"]
    data = []
    for raw in rows[1:]:
        d = dict(zip(head, raw))
        art = str(d["Артикул"]).strip()
        props = {}
        for col, code in COLS.items():
            v = d.get(col)
            if v is None or str(v).strip() == "":
                continue
            v = re.sub(r"\s+", " ", str(v)).strip()
            v = VALUE_FIX.get((code, v), v)
            props[code] = int(float(v)) if code in NUM else v
        pat = re.compile(r"(?<![\w-])" + re.escape(art) + r"(?![\w-])")
        hits = [int(i["ID"]) for i in items if pat.search(i["NAME"])]
        data.append(
            {
                "art": art,
                "name": make_name(d["Название"], props),
                "rrc": round(float(d["РРЦ, руб"]), 2),
                "opt": round(float(d["ОПТ, руб"]), 2),
                "img": [
                    u.strip() for u in str(d["Изображение"]).split(",") if u.strip()
                ],
                "props": props,
                "detail": "",
                "match": hits[0] if len(hits) == 1 else DUP_PICK.get(art, 0),
                "dups": hits if len(hits) > 1 else [],
            }
        )
    assert len({r["art"] for r in data}) == len(data), "дубли артикулов"
    used = [r["match"] for r in data if r["match"]]
    assert len(used) == len(set(used)), "один товар 1С на два артикула"
    with open("rgw_peregorodki_data.json", "w") as f:
        json.dump(data, f, ensure_ascii=False, indent=1)
    print(
        len(data),
        "строк, совпало с 1С:",
        len(used),
        "дубли 1С:",
        [(r["art"], r["dups"]) for r in data if r["dups"]],
    )


if __name__ == "__main__":
    main(*sys.argv[1:3])
