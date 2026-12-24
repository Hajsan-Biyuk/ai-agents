#!/usr/bin/env python3
"""
«Центр сантехники» → сайт: наличие и розничная цена по партнёрскому API (cs-online.su).

    python3 santehcentr_sync.py                  # dry-run: только отчёт, на сайте ничего не меняется
    python3 santehcentr_sync.py --apply          # записать на сайт
    python3 santehcentr_sync.py --stock-only     # без цен (быстро, для дневных запусков)
    python3 santehcentr_sync.py --content FILE   # «Контент» из файла (xlsx/zip) вместо скачивания из кабинета
    python3 santehcentr_sync.py --seed FILE      # разово: старый каталог (xlsx) — его товары тоже считать товарами ЦС
    python3 santehcentr_sync.py --force          # пропустить защиту от массовых изменений

Связка: остатки API (своя нумерация) → по точному названию → строка «Контента» из кабинета поставщика →
«Артикул производителя» = артикул на сайте. Цена — individual_prices по «Код товара» + артикулу (розница, rrc).
Наличие: остаток > 0 на любом складе → «В наличии» (500), иначе 0 → «Ожидается поставка…» (сайт).
Нет в «Контенте» → 0; нет absent_days дней подряд → снять с публикации (вернуть, если появился снова).
Название не нашлось в API → остаток не трогаем, только в отчёт. Новые товары не создаются.
Сайт: local/tools/import/sc_sync.php (тот же токен, что у receive.php).
"""

from __future__ import annotations

import argparse
import fcntl
import http.cookiejar
import io
import json
import sys
import time
import urllib.error
import urllib.parse
import urllib.request
import zipfile
from collections import Counter, defaultdict
from datetime import date, datetime
from pathlib import Path

import pandas as pd
import yaml

from raw_utils import normalize_article

IMPORT_DIR = Path(__file__).resolve().parent
WORK = IMPORT_DIR / "data" / "santehcentr_api"
REPORTS = IMPORT_DIR / "reports"
STATE_FILE = WORK / "state.json"

API = "https://cs-online.su/api/clients"
CABINET = "https://crimea.cs-online.su"
# nginx поставщика отдаёт 403 на User-Agent curl/python
UA = "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131 Safari/537.36"
BATCH = 500
DEFAULTS = {
    "absent_days": 30,  # нет в «Контенте» столько дней → снять с публикации
    "max_out_share": 0.3,  # доля товаров, ушедших в «нет в наличии» за раз, выше — стоп
    "max_deactivate": 200,
    "max_price_jump": 3.0,  # цена изменилась больше чем в N раз — не ставим, в отчёт
    "price_pause": 0.3,
    "min_api_products": 3000,
    "min_content_rows": 1000,
}


def log(msg: str) -> None:
    print(f"{datetime.now():%Y-%m-%d %H:%M:%S} {msg}", flush=True)


def name_key(value) -> str:
    return " ".join(str(value or "").split())


# ------------------------------------------------------------------ поставщик


def supplier_post(url: str, body: dict, timeout: int = 120):
    req = urllib.request.Request(
        url,
        data=json.dumps(body, ensure_ascii=False).encode(),
        method="POST",
        headers={
            "User-Agent": UA,
            "Content-Type": "application/json",
            "Accept": "application/json",
        },
    )
    with urllib.request.urlopen(req, timeout=timeout) as resp:
        return json.loads(resp.read())


def fetch_stock(sc: dict) -> dict:
    data = supplier_post(f"{API}/store_amount/", {"API_KEY": sc["api_key"]})
    if not isinstance(data, dict) or "error" in data:
        raise RuntimeError(f"store_amount: {str(data)[:200]}")
    return data


def stock_total(stores) -> float:
    total = 0.0
    for value in (stores or {}).values():
        try:
            total += float(str(value).replace(",", ".").strip() or 0)
        except ValueError:
            continue
    return total


def fetch_price(sc: dict, row: dict) -> float | None:
    """Розничная цена (rrc) по одному товару; None — нет цены или ошибка."""
    body = {
        "product_code": row["code"],
        "full_article": row["article_raw"],
        "region": sc.get("region", "SMF"),
        "user_inn": str(sc["inn"]),
    }
    try:
        data = supplier_post(f"{API}/individual_prices/", body, timeout=30)
    except urllib.error.HTTPError as e:
        if e.code == 404:
            return None
        raise
    if not isinstance(data, dict) or data.get("SUCCESS") is False:
        return None
    try:
        rrc = float(data.get("rrc") or 0)
    except (TypeError, ValueError):
        return None
    return rrc if rrc > 0 else None


def download_content(sc: dict) -> Path:
    """«Контент» из кабинета (zip с Excel) → data/santehcentr_api/content_YYYY-MM-DD.xlsx, раз в сутки."""
    dest = WORK / f"content_{date.today():%Y-%m-%d}.xlsx"
    if dest.is_file():
        return dest
    cj = http.cookiejar.CookieJar()
    op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cj))
    op.addheaders = [("User-Agent", UA)]
    op.open(f"{CABINET}/auth/", timeout=60).read()
    form = urllib.parse.urlencode(
        {
            "backurl": "/personal/",
            "AUTH_FORM": "Y",
            "TYPE": "AUTH",
            "POPUP_AUTH": "N",
            "USER_LOGIN": str(sc["cabinet_login"]),
            "USER_PASSWORD": str(sc["cabinet_password"]),
            "USER_REMEMBER": "N",
            "Login": "Y",
        }
    ).encode()
    html = (
        op.open(f"{CABINET}/auth/?login=yes", data=form, timeout=60)
        .read()
        .decode("utf-8", "replace")
    )
    if "logout=yes" not in html:
        raise RuntimeError(
            "вход в кабинет поставщика не удался (логин/пароль в config.yaml)"
        )
    data = op.open(f"{CABINET}/download_content.php", timeout=600).read()
    xlsx = extract_xlsx(data)
    WORK.mkdir(parents=True, exist_ok=True)
    tmp = dest.with_suffix(".tmp")
    tmp.write_bytes(xlsx)
    tmp.rename(dest)
    for old in sorted(WORK.glob("content_*.xlsx"))[:-5]:
        old.unlink()
    return dest


def extract_xlsx(data: bytes) -> bytes:
    if not data.startswith(b"PK"):
        raise RuntimeError("«Контент»: пришёл не архив/Excel (сессия кабинета?)")
    zf = zipfile.ZipFile(io.BytesIO(data))
    names = zf.namelist()
    if "[Content_Types].xml" in names:  # это сам xlsx, не архив
        return data
    members = [i for i in zf.infolist() if i.filename.lower().endswith(".xlsx")]
    if not members:
        raise RuntimeError(f"«Контент»: в архиве нет .xlsx ({names[:5]})")
    best = max(members, key=lambda i: i.file_size)
    if best.file_size > 300 * 1024 * 1024:
        raise RuntimeError("«Контент»: файл в архиве больше 300 МБ")
    return zf.read(best)


def read_content(path: Path) -> list[dict]:
    """Строки каталога поставщика: article (как на сайте), article_raw, code («Код товара»), name."""
    source = path
    if zipfile.is_zipfile(path) and path.suffix.lower() != ".xlsx":
        source = io.BytesIO(extract_xlsx(path.read_bytes()))
    xl = pd.ExcelFile(source)
    rows: list[dict] = []
    seen: set[str] = set()
    for sheet in xl.sheet_names:
        if sheet.strip().lower() in {"оглавление", "meta"}:
            continue
        head = xl.parse(sheet, header=None, nrows=10, dtype=str)
        header_row = next(
            (
                i
                for i, r in head.iterrows()
                if any(str(v).strip() == "Артикул производителя" for v in r.values)
            ),
            None,
        )
        if header_row is None:
            continue
        df = xl.parse(sheet, header=header_row, dtype=str)
        df.columns = [str(c).strip() for c in df.columns]
        if not {"Артикул производителя", "Код товара", "Наименование товара"} <= set(
            df.columns
        ):
            continue
        for _, r in df.iterrows():
            raw = r.get("Артикул производителя")
            article = normalize_article(raw)
            if not article or article in seen:
                continue
            seen.add(article)
            code = str(r.get("Код товара") or "").strip()
            rows.append(
                {
                    "article": article,
                    "article_raw": str(raw).strip(),
                    "code": "" if code.lower() == "nan" else code,
                    "name": name_key(r.get("Наименование товара")),
                }
            )
    return rows


# ------------------------------------------------------------------ сайт


def site_post(config: dict, body: dict) -> dict:
    req = urllib.request.Request(
        config["url"].rstrip("/") + "/local/tools/import/sc_sync.php",
        data=json.dumps(body, ensure_ascii=False).encode(),
        method="POST",
        headers={
            "X-Import-Token": config["token"],
            "Content-Type": "application/json",
            "User-Agent": "atrium-import",
        },
    )
    last = None
    for _ in range(3):
        try:
            with urllib.request.urlopen(req, timeout=280) as resp:
                return json.loads(resp.read())
        except urllib.error.HTTPError as e:
            raise RuntimeError(f"сайт {e.code}: {e.read()[:300]!r}") from e
        except Exception as e:  # noqa: BLE001
            last = e
            time.sleep(5)
    raise RuntimeError(f"сайт недоступен: {last}")


def site_apply(
    config: dict, items: list, deactivate: list, activate: list, dry_run: bool
) -> dict:
    total: dict = Counter()
    samples: dict = defaultdict(list)
    batches = [items[i : i + BATCH] for i in range(0, len(items), BATCH)] or [[]]
    for n, batch in enumerate(batches):
        last = n == len(batches) - 1
        rep = site_post(
            config,
            {
                "action": "apply",
                "dry_run": dry_run,
                "items": batch,
                "deactivate": deactivate if last else [],
                "activate": activate if last else [],
            },
        )
        if "error" in rep:
            raise RuntimeError(f"сайт: {rep}")
        for k, v in rep.items():
            if isinstance(v, (int, float)) and not isinstance(v, bool):
                total[k] += v
            elif isinstance(v, list):
                samples[k].extend(v)
    if not dry_run and total.get("changed", 0) > 0:
        # сброс кеша каталога и композита — только если что-то поменялось
        site_post(config, {"action": "finish", "dry_run": False})
    return {**total, **samples}


# ------------------------------------------------------------------ main


def load_state() -> dict:
    if STATE_FILE.is_file():
        return json.loads(STATE_FILE.read_text(encoding="utf-8"))
    return {"absent_since": {}, "deactivated": [], "last": {}}


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument(
        "--apply",
        action="store_true",
        help="записать на сайт (по умолчанию только отчёт)",
    )
    ap.add_argument("--stock-only", action="store_true", help="без цен")
    ap.add_argument("--content", type=Path, help="«Контент» из файла вместо кабинета")
    ap.add_argument(
        "--seed",
        type=Path,
        action="append",
        default=[],
        help="старый каталог: тоже товары ЦС",
    )
    ap.add_argument(
        "--force", action="store_true", help="пропустить защиту от массовых изменений"
    )
    ap.add_argument(
        "--limit-prices",
        type=int,
        default=0,
        help="для проверки: цены только у N товаров",
    )
    args = ap.parse_args()

    config = yaml.safe_load((IMPORT_DIR / "config.yaml").read_text(encoding="utf-8"))
    sc = config["suppliers"]["santehcentr"]
    opt = {**DEFAULTS, **(sc.get("sync") or {})}
    WORK.mkdir(parents=True, exist_ok=True)
    REPORTS.mkdir(parents=True, exist_ok=True)
    lock = open(WORK / ".lock", "w")  # noqa: SIM115
    try:
        fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
    except OSError:
        log("уже идёт другой запуск — выходим")
        return 0

    state = load_state()
    today = date.today()
    mode = "APPLY" if args.apply else "dry-run"
    log(f"=== santehcentr_sync {mode}{' stock-only' if args.stock_only else ''}")

    # 1. «Контент» поставщика
    content_path = args.content or download_content(sc)
    content = read_content(content_path)
    prev_rows = state["last"].get("content_rows", 0)
    log(f"«Контент» {content_path.name}: {len(content)} товаров (было {prev_rows})")
    if len(content) < opt["min_content_rows"] or (
        prev_rows and len(content) < prev_rows * 0.8 and not args.force
    ):
        log("СТОП: в «Контенте» подозрительно мало товаров — сайт не трогаем")
        return 2
    by_article = {r["article"]: r for r in content}

    seed_articles: set[str] = set()
    for path in args.seed:
        seed_articles |= {r["article"] for r in read_content(path)}
    if seed_articles:
        log(f"старый каталог: {len(seed_articles)} артикулов")

    # 2. Остатки API → по названию
    stock = fetch_stock(sc)
    prev_api = state["last"].get("api_products", 0)
    log(f"API остатки: {len(stock)} товаров (было {prev_api})")
    if len(stock) < opt["min_api_products"] or (
        prev_api and len(stock) < prev_api * 0.8 and not args.force
    ):
        log("СТОП: API отдал подозрительно мало товаров — сайт не трогаем")
        return 2
    api_by_name: dict[str, list[float]] = defaultdict(list)
    for item in stock.values():
        api_by_name[name_key(item.get("NAME"))].append(stock_total(item.get("STORES")))
    content_names = Counter(r["name"] for r in content)
    in_stock: dict[str, bool | None] = {}
    for r in content:
        totals = api_by_name.get(r["name"])
        if content_names[r["name"]] > 1 or not totals or len(totals) > 1:
            in_stock[r["article"]] = None  # не связали — остаток не трогаем
        else:
            in_stock[r["article"]] = totals[0] > 0

    # 3. Что из этого есть на сайте
    st = site_post(
        config, {"action": "state", "articles": sorted(set(by_article) | seed_articles)}
    )
    site_items = st["items"]
    site_by_article: dict[str, list[dict]] = defaultdict(list)
    for it in site_items:
        site_by_article[it["article"]].append(it)
    log(f"на сайте: {len(site_by_article)} артикулов ЦС, помечено {st['marked']}")

    # 4. Цены (по одному товару)
    prices: dict[str, float] = {}
    fetched: dict[str, float] = {}
    price_skipped: list[dict] = []
    if not args.stock_only:
        want = [
            a
            for a in sorted(site_by_article)
            if a in by_article and by_article[a]["code"]
        ]
        if args.limit_prices:
            want = want[: args.limit_prices]
        errors = 0
        t0 = time.time()
        for n, article in enumerate(want, 1):
            try:
                rrc = fetch_price(sc, by_article[article])
            except Exception as e:  # noqa: BLE001
                errors += 1
                rrc = None
                if errors <= 3:
                    log(f"цена {article}: {e}")
            if rrc:
                fetched[article] = rrc
                cur = next(
                    (s["price"] for s in site_by_article[article] if s.get("price")),
                    None,
                )
                if cur and max(rrc / cur, cur / rrc) > opt["max_price_jump"]:
                    price_skipped.append(
                        {"article": article, "site": cur, "supplier": rrc}
                    )
                else:
                    prices[article] = rrc
            if n >= 100 and errors / n > 0.2:
                log(f"СТОП цен: {errors} ошибок из {n} — цены не меняем")
                prices = {}
                break
            if n % 500 == 0:
                log(f"цены: {n}/{len(want)}, ошибок {errors}, {time.time() - t0:.0f} с")
            time.sleep(opt["price_pause"])
        log(
            f"цены: получено {len(prices)} из {len(want)}, ошибок {errors}, скачков > x{opt['max_price_jump']}: {len(price_skipped)}"
        )

    # 5. Что отправить на сайт
    items, absent, deactivate, activate = [], [], [], []
    absent_since = dict(state["absent_since"])
    deactivated = set(state["deactivated"])
    for article, rows in site_by_article.items():
        if article in by_article:
            absent_since.pop(article, None)
            items.append(
                {
                    "article": article,
                    "in_stock": in_stock.get(article),
                    "price": prices.get(article),
                }
            )
            if article in deactivated and any(r["active"] == "N" for r in rows):
                activate.append(article)
        else:  # был у поставщика (метка или старый каталог), в «Контенте» больше нет
            since = absent_since.setdefault(article, today.isoformat())
            absent.append(article)
            items.append({"article": article, "in_stock": False, "price": None})
            days = (today - date.fromisoformat(since)).days
            if days >= opt["absent_days"] and any(r["active"] == "Y" for r in rows):
                deactivate.append(article)

    nomatch = [
        a for a in site_by_article if a in by_article and in_stock.get(a) is None
    ]
    # Таблица «было → станет» по каждому товару — для заказчика (reports/*.json → Excel)
    table = []
    for it in items:
        a = it["article"]
        rows = site_by_article[a]
        stock_new = {True: "в наличии", False: "ожидается поставка"}.get(
            it["in_stock"], "не связали по названию — без изменений"
        )
        note = ""
        if a in fetched and a not in prices:
            note = f"отличие больше чем в {opt['max_price_jump']:g} раза — не меняем"
        table.append(
            {
                "article": a,
                "ids": [r["id"] for r in rows],
                "name": by_article[a]["name"] if a in by_article else "",
                "in_content": a in by_article,
                "site_price": next((r["price"] for r in rows if r.get("price")), None),
                "supplier_price": fetched.get(a),
                "price_note": note,
                "site_qty": rows[0].get("qty"),
                "stock_new": stock_new,
            }
        )
    summary = {
        "content_rows": len(content),
        "api_products": len(stock),
        "site_articles": len(site_by_article),
        "in_stock": sum(1 for i in items if i["in_stock"] is True),
        "out_of_stock": sum(1 for i in items if i["in_stock"] is False),
        "stock_unknown_nomatch": len(nomatch),
        "absent_from_content": len(absent),
        "deactivate": len(deactivate),
        "activate": len(activate),
        "prices": len(prices),
    }
    log("итог: " + json.dumps(summary, ensure_ascii=False))

    # 6. Сначала всегда dry-run на сайте — он считает, что реально поменяется
    dry = site_apply(config, items, deactivate, activate, dry_run=True)
    log(
        "сайт (проверка): помечено {marked}, в наличие {to_in_stock}, в «ожидается» {to_out_of_stock}, "
        "остаток → 500 {qty_normalized}, цен {price_changed}, снять {deactivated}, вернуть {activated}, "
        "не найдено {not_found}, ошибок {e}".format(
            e=len(dry.get("errors", [])),
            **{
                k: dry.get(k, 0)
                for k in (
                    "marked",
                    "to_in_stock",
                    "to_out_of_stock",
                    "qty_normalized",
                    "price_changed",
                    "deactivated",
                    "activated",
                    "not_found",
                )
            },
        )
    )

    report = {
        "at": datetime.now().isoformat(timespec="seconds"),
        "mode": mode,
        "content_file": content_path.name,
        "summary": summary,
        "site_dry_run": dry,
        "price_skipped_jump": price_skipped,
        "nomatch_articles": nomatch,
        "absent_articles": absent,
        "deactivate": deactivate,
        "activate": activate,
        "table": table,
    }
    stamp = datetime.now().strftime("%Y-%m-%d_%H%M")
    (REPORTS / f"santehcentr_sync_{stamp}.json").write_text(
        json.dumps(report, ensure_ascii=False, indent=1), encoding="utf-8"
    )

    if not args.apply:
        log("dry-run: на сайте ничего не менялось")
        return 0

    # 7. Защита от массовых изменений
    base = max(1, summary["site_articles"])
    if not args.force:
        if dry.get("to_out_of_stock", 0) > base * opt["max_out_share"]:
            log(
                f"СТОП: в «ожидается» уходят {dry['to_out_of_stock']} из {base} — проверить, запуск с --force"
            )
            return 3
        if len(deactivate) > opt["max_deactivate"]:
            log(
                f"СТОП: снять с публикации {len(deactivate)} — проверить, запуск с --force"
            )
            return 3

    res = site_apply(config, items, deactivate, activate, dry_run=False)
    log(
        "ЗАПИСАНО: изменено {changed}, цен {price_changed}, в наличие {to_in_stock}, в «ожидается» {to_out_of_stock}, "
        "снято {deactivated}, возвращено {activated}, ошибок {e}".format(
            e=len(res.get("errors", [])),
            **{
                k: res.get(k, 0)
                for k in (
                    "changed",
                    "price_changed",
                    "to_in_stock",
                    "to_out_of_stock",
                    "deactivated",
                    "activated",
                )
            },
        )
    )
    report["site_applied"] = res
    (REPORTS / f"santehcentr_sync_{stamp}.json").write_text(
        json.dumps(report, ensure_ascii=False, indent=1), encoding="utf-8"
    )

    state["absent_since"] = absent_since
    state["deactivated"] = sorted((deactivated | set(deactivate)) - set(activate))
    state["last"] = {
        "content_rows": len(content),
        "api_products": len(stock),
        "at": report["at"],
    }
    STATE_FILE.write_text(
        json.dumps(state, ensure_ascii=False, indent=1), encoding="utf-8"
    )
    return 0


if __name__ == "__main__":
    sys.exit(main())
