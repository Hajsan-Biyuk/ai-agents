"""Живой поиск Ajax Search Lite на sabona-crimea.ru.

python3 -I asl_query.py out.json запрос1 запрос2 … → время, всего найдено, топ-10 ID.
Формат запроса снят из браузера (поле поиска в шапке), 17.12.2026.
SABONA_SEARCH_TEST=1 — с заголовком X-Sabona-Search-Test (новая логика метаполей до включения всем).
"""

import json
import os
import re
import sys
import time
import urllib.parse
import urllib.request
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path

HEADERS = {
    "User-Agent": "Mozilla/5.0",
    "Content-Type": "application/x-www-form-urlencoded",
}
if os.environ.get("SABONA_SEARCH_TEST"):
    HEADERS["X-Sabona-Search-Test"] = "1"

OPTS = (
    "customset[]=product&asl_gen[]=excerpt&asl_gen[]=content&asl_gen[]=title"
    "&qtranslate_lang=0&filters_initial=1&filters_changed=0"
)


def one(q):
    data = urllib.parse.urlencode(
        {
            "action": "ajaxsearchlite_search",
            "aslp": q,
            "asid": "1",
            "options": OPTS,
            "asl_req_json": "1",
        }
    ).encode()
    req = urllib.request.Request(
        "https://sabona-crimea.ru/wp-admin/admin-ajax.php",
        data=data,
        headers=HEADERS,
    )
    t = time.time()
    body = urllib.request.urlopen(req, timeout=120).read().decode("utf-8", "replace")
    dt = round(time.time() - t, 2)
    m = re.search(r"___ASLSTART___(.*)___ASLEND___", body, re.DOTALL)
    raw = m.group(1) if m else body
    try:
        js = json.loads(raw)
    except ValueError:
        js = None
    html = js.get("html", "") if isinstance(js, dict) else raw
    ids = list(dict.fromkeys(re.findall(r"asl_r_pagepost_(\d+)", html)))
    full = js.get("full_results_count") if isinstance(js, dict) else None
    return q, {"sec": dt, "ids": ids, "full": full}


out, qs = Path(sys.argv[1]), sys.argv[2:]
with ThreadPoolExecutor(3) as ex:
    res = dict(ex.map(one, qs))
out.write_text(json.dumps(res, ensure_ascii=False, indent=1), encoding="utf-8")
for q, r in res.items():
    print(f"{q!r:24} {r['sec']:6}s  всего={r['full']}  топ={r['ids'][:10]}")
