"""Обход теста по списку (stage/urls.tsv) и сравнение с боем. python3 -I crawl.py stage"""

import collections
import concurrent.futures as cf
import re
import subprocess
import sys
from pathlib import Path

stage = Path(sys.argv[1])
TEST, PROD = "https://rover-stone.sheer82.ru", "https://rover-stone.ru"
rows = [
    x.split("\t") for x in (stage / "urls.tsv").read_text().splitlines() if "\t" in x
]


def get(url):
    r = subprocess.run(
        ["curl", "-s", "-m", "45", "-w", "\n%{http_code}", url],
        check=False,
        capture_output=True,
    )
    body, _, code = r.stdout.decode(errors="replace").rpartition("\n")
    return code, body


def text(html):
    html = re.sub(r"(?s)<(script|style|noscript)\b.*?</\1>", " ", html)
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", html)).strip()


codes, bad, old, errs, assets, diff = collections.Counter(), [], [], [], set(), []
key = [u for t, u in rows if t in ("page", "post", "term")]
for t in ("product", "ky_product", "ky_project"):
    key += [u for x, u in rows if x == t][:3]
with cf.ThreadPoolExecutor(6) as ex, cf.ThreadPoolExecutor(2) as px:
    prod = {u: px.submit(get, u.replace(TEST, PROD)) for u in key}
    for (t, u), (code, body) in zip(rows, ex.map(lambda r: get(r[1]), rows)):
        codes[t, code] += 1
        if code != "200":
            bad.append((code, u))
        if re.search(r"//rover-stone\.ru|/\\?/rover-stone\.ru|kamen-yug\.local", body):
            old.append(u)
        if re.search(
            r"Fatal error|Warning</b>|Notice</b>|Deprecated</b>|критическая ошибка",
            body,
        ):
            errs.append(u)
        if code == "200" and "noindex" not in body:
            errs.append("нет noindex: " + u)
        assets |= set(
            re.findall(
                TEST + r"/[^\"'\s)<>\\]+\.(?:css|js|jpe?g|png|webp|svg|woff2?|mp4|pdf)",
                body,
            )
        )
        if u in prod:
            pc, pb = prod[u].result()
            a, b = (
                text(body),
                text(pb).replace("rover-stone.ru", "rover-stone.sheer82.ru"),
            )
            if pc != code or a != b:
                diff.append(
                    f"{u.replace(TEST, '')}: бой {pc}/{len(b)} тест {code}/{len(a)}"
                )
print("коды:", dict(codes))
print("не 200:", bad[:20])
print("старый адрес:", len(old), old[:10])
print("ошибки:", len(errs), errs[:10])
print(
    f"сравнено с боем {len(key)}, текст отличается: {len(diff)}", *diff[:25], sep="\n  "
)
(stage / "assets.txt").write_text("\n".join(sorted(assets)))
print("файлов на страницах:", len(assets))
