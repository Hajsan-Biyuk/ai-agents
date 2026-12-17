"""Сводка SEO-обхода: python3 crawl_sum.py crawl.json"""

import collections
import json
import sys
from urllib.parse import urlsplit

d = json.load(open(sys.argv[1], encoding="utf-8"))
P = d["pages"]
host = lambda u: urlsplit(u).hostname
path = lambda u: urlsplit(u).path

print("pages", len(P), "sitemap", len(d["sitemap"]))
print(
    "status by host",
    sorted(collections.Counter((host(p["url"]), p["code"]) for p in P).items()),
)
for p in P:
    if p["code"] in (301, 302, 307, 308):
        print("  redirect", p["url"], "->", p.get("loc"))
    if p["code"] in (404, 500, 503, 0):
        print("  ", p["code"], p["url"], p.get("err", ""))

ok = [p for p in P if p["code"] == 200]
for h in sorted({host(p["url"]) for p in ok}):
    hp = [p for p in ok if host(p["url"]) == h]
    titles = collections.Counter(p.get("title") for p in hp)
    descs = collections.Counter(p.get("desc") for p in hp)
    print(f"\n### {h}: 200={len(hp)}")
    print(
        " no title",
        sum(not p.get("title") for p in hp),
        "| dup titles",
        sum(v for v in titles.values() if v > 1),
        "| no desc",
        sum(not p.get("desc") for p in hp),
        "| dup desc",
        sum(v for k, v in descs.items() if v > 1 and k),
    )
    print(
        " h1=0",
        [path(p["url"]) for p in hp if len(p.get("h1", [])) == 0][:8],
        "| h1>1",
        [(path(p["url"]), len(p["h1"])) for p in hp if len(p.get("h1", [])) > 1][:8],
    )
    nc = [p for p in hp if not p.get("canonical")]
    badc = [
        p
        for p in hp
        if p.get("canonical") and p["canonical"].rstrip("/") != p["url"].rstrip("/")
    ]
    print(
        " no canonical",
        len(nc),
        "| canonical != url",
        len(badc),
        [(path(p["url"]), p["canonical"]) for p in badc[:6]],
    )
    print(
        " noindex",
        [path(p["url"]) for p in hp if p.get("robots") and "noindex" in p["robots"]][
            :20
        ],
    )
    print(
        " no og:image",
        sum(not p.get("og_image") for p in hp),
        "| jsonld types",
        collections.Counter(t for p in hp for t in p.get("jsonld", [])).most_common(8),
    )
    print(
        " microdata",
        collections.Counter(t for p in hp for t in p.get("micro", [])).most_common(8),
    )
    print(
        " imgs",
        sum(p.get("imgs", 0) for p in hp),
        "no alt",
        sum(p.get("noalt", 0) for p in hp),
        "| mixed http",
        sum(p.get("mixed", 0) for p in hp),
    )
    t = sorted(p["t"] for p in hp)
    print(
        f" time median {t[len(t) // 2]:.2f}s p90 {t[int(len(t) * 0.9)]:.2f}s max {t[-1]:.2f}s",
        max(hp, key=lambda p: p["t"])["url"],
    )
    sz = sorted(p.get("size", 0) for p in hp)
    print(
        f" html size median {sz[len(sz) // 2] / 1024:.0f}KB max {sz[-1] / 1024:.0f}KB"
    )
    print(" top dup titles", [(k, v) for k, v in titles.most_common(5) if v > 1])
    print(
        " titles too long >70",
        sum(len(p.get("title") or "") > 70 for p in hp),
        "| desc too long >180",
        sum(len(p.get("desc") or "") > 180 for p in hp),
        "| desc short <70",
        sum(0 < len(p.get("desc") or "") < 70 for p in hp),
    )

# Сравнение городов: тот же путь — одинаковые title/description/h1?
by = collections.defaultdict(dict)
for p in ok:
    by[path(p["url"])][host(p["url"])] = p
same_t = same_d = same_h = n = 0
for pth, hs in by.items():
    if len(hs) == 3:
        n += 1
        same_t += len({hs[h].get("title") for h in hs}) == 1
        same_d += len({hs[h].get("desc") for h in hs}) == 1
        same_h += len({tuple(hs[h].get("h1", [])) for h in hs}) == 1
print(
    f"\ncities: paths on all 3 hosts={n}, same title={same_t}, same desc={same_d}, same h1={same_h}"
)
ex = next(
    (
        hs
        for pth, hs in by.items()
        if "/catalog/" in pth and len(hs) == 3 and pth.count("/") > 4
    ),
    None,
)
if ex:
    for h, p in ex.items():
        print(
            " ",
            h,
            "|",
            p.get("title"),
            "|",
            (p.get("desc") or "")[:90],
            "| canon",
            p.get("canonical"),
        )
# Каноникалы поддоменов указывают на основной домен?
print(
    "subdomain canonical -> main",
    sum(
        1
        for p in ok
        if host(p["url"]) != "pksmarket.ru"
        and (p.get("canonical") or "").startswith("https://pksmarket.ru")
    ),
)
print(
    "\nbroken internal links:",
    [(lk["url"], lk["code"]) for lk in d["links"] if lk["code"] not in (200, 301, 302)],
)
print(
    "redirecting internal links:",
    [(lk["url"], lk.get("loc")) for lk in d["links"] if lk["code"] in (301, 302)][:15],
)
in_sm = {path(u) for u in d["sitemap"]}
linked = {
    path(lk)
    for p in ok
    if host(p["url"]) == "pksmarket.ru"
    for lk in p.get("links", [])
    if host(lk) == "pksmarket.ru"
}
print(
    "linked catalog pages not in sitemap",
    sorted(
        x for x in linked - in_sm if x.startswith("/catalog/") and "/filter/" not in x
    )[:15],
)
sm_codes = collections.Counter(
    p["code"] for p in P if host(p["url"]) == "pksmarket.ru" and path(p["url"]) in in_sm
)
print("sitemap urls status on main host", sm_codes)
