"""Самопроверка santehcentr_sync: CSV «Контента», архив, наличие, правило цен.  python3 test_santehcentr_sync.py"""

import io
import zipfile
from collections import Counter

import santehcentr_sync as s


def make_zip(files: dict) -> bytes:
    buf = io.BytesIO()
    with zipfile.ZipFile(buf, "w") as zf:
        for name, data in files.items():
            zf.writestr(name, data)
    return buf.getvalue()


def test_csv():
    text = (
        "NAME;DETAIL_TEXT;Артикул краткий;Артикул полный;Код\r\n"
        'Излив Hansgrohe  Metris (31494000);"строка 1<br />\nстрока 2";31494000;31494000;00020410\r\n'
        "Дубль;;;31494000;00000001\r\n"
        "Без полного;;ABC-1;;00000002\r\n"
        "Пустой;;;;00000003\r\n"
    )
    rows = s.read_content_csv(text.encode("cp1251"))
    assert [r["article_raw"] for r in rows] == ["31494000", "ABC-1"], rows
    assert rows[0]["code"] == "00020410"
    assert (
        rows[0]["name"] == "Излив Hansgrohe Metris (31494000)"
    )  # пробелы схлопнуты, как у API
    try:
        s.read_content_csv("NAME;Код\r\nx;1\r\n".encode("cp1251"))
    except RuntimeError as e:
        assert "Артикул полный" in str(e)
    else:
        raise AssertionError("нет колонки — должна быть ошибка")


def test_extract():
    big, small = b"x" * 100, b"y" * 10
    data, suffix = s.extract_content(make_zip({"Ванны.csv": small, "_Общий.csv": big}))
    assert (data, suffix) == (big, ".csv")
    for bad in (b"<html>login</html>", make_zip({"readme.txt": b"1"})):
        try:
            s.extract_content(bad)
        except RuntimeError:
            pass
        else:
            raise AssertionError("должна быть ошибка")


def test_stock():
    api = {"А": [5.0], "Б": [0.0], "В": [1.0, 2.0]}
    names = Counter({"А": 1, "Б": 1, "В": 1, "Г": 2})
    row = lambda n: {"name": n}
    assert s.stock_decision(row("А"), True, api, names) == (True, True)
    assert s.stock_decision(row("Б"), False, api, names) == (
        True,
        False,
    )  # нет в «Контенте», но живой в API
    assert s.stock_decision(row("В"), True, api, names) == (
        True,
        None,
    )  # в API два товара с таким названием
    assert s.stock_decision(row("Д"), True, api, names) == (
        True,
        None,
    )  # в «Контенте» есть, в API не нашли
    assert s.stock_decision(row("Д"), False, api, names) == (
        False,
        None,
    )  # нигде нет — отсутствует
    assert s.stock_decision(None, False, api, names) == (False, None)


def test_price():
    assert s.price_decision(120, 100, True, 3) == (
        120,
        "",
    )  # старый, РРЦ выше — поднимаем
    assert s.price_decision(80, 100, True, 3) == (
        None,
        "РРЦ не выше нашей — не снижаем",
    )
    assert s.price_decision(100, 100, True, 3)[0] is None
    assert s.price_decision(80, 100, False, 3) == (80, "")  # новый — ровно РРЦ
    assert s.price_decision(500, None, True, 3) == (500, "")  # на сайте цены нет
    assert s.price_decision(1000, 100, True, 3)[1].startswith(
        "отличие"
    )  # комплект/деталь
    assert s.price_decision(None, 100, False, 3) == (None, "")


if __name__ == "__main__":
    for fn in (test_csv, test_extract, test_stock, test_price):
        fn()
    print("ok")
