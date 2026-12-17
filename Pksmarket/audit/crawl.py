"""SEO-обход pksmarket.ru и поддоменов городов (только GET): python3 crawl.py out.json
Берёт адреса из карты сайта Краснодара + служебные страницы, открывает тот же путь на трёх хостах."""

import concurrent.futures as cf
import html
import json
import re
import sys
import time
import urllib.error
import urllib.request
from urllib.parse import urljoin, urlsplit

HOSTS = ["pksmarket.ru", "simferopol.pksmarket.ru", "mariupol.pksmarket.ru"]
EXTRA = [
    "/",
    "/catalog/",
    "/contacts/",
    "/thanks/",
    "/test/",
    "/test_tovar/",
    "/personal/",
    "/auth/",
    "/login/",
    "/followers/",
    "/search/",
    "/personal/cart/",
    "/sales/",
    "/news/",
    "/nesushchestvuyushchaya-stranica-404/",
]
UA = "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36 SheerAudit"


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k):
        return None


opener = urllib.request.build_opener(NoRedirect)


def get(url):
    time.sleep(0.45)  # защита статистики Битрикса: 60 хитов за 10 с = бан IP на 5 мин
    t = time.time()
    req = urllib.request.Request(
        url, headers={"User-Agent": UA, "Accept-Encoding": "identity"}
    )
    try:
        r = opener.open(req, timeout=40)
        code, hdr, body = r.status, dict(r.headers), r.read()
    except urllib.error.HTTPError as e:
        code, hdr, body = e.code, dict(e.headers), e.read()
    except Exception as e:  # сеть
        return {
            "url": url,
            "code": 0,
            "err": str(e)[:120],
            "t": round(time.time() - t, 2),
        }
    return {
        "url": url,
        "code": code,
        "loc": hdr.get("Location", ""),
        "t": round(time.time() - t, 2),
        "body": body.decode("utf-8", "replace")
        if "html" in hdr.get("Content-Type", "")
        else "",
    }


def one(rx, s, flags=re.IGNORECASE | re.DOTALL):
    m = re.search(rx, s, flags)
    return html.unescape(re.sub(r"\s+", " ", m.group(1)).strip()) if m else None


def meta(s, name):
    for m in re.finditer(r"<meta\b[^>]*>", s, re.IGNORECASE):
        tag = m.group(0)
        if re.search(
            r'(name|property)\s*=\s*["\']%s["\']' % re.escape(name), tag, re.IGNORECASE
        ):
            c = re.search(r'content\s*=\s*["\']([^"\']*)', tag, re.IGNORECASE)
            return html.unescape(c.group(1).strip()) if c else ""
    return None


def parse(res):
    s = res.pop("body", "")
    if not s:
        return res
    h1 = [
        re.sub(r"<[^>]+>|\s+", " ", x).strip()
        for x in re.findall(r"<h1\b[^>]*>(.*?)</h1>", s, re.IGNORECASE | re.DOTALL)
    ]
    imgs = re.findall(r"<img\b[^>]*>", s, re.IGNORECASE)
    noalt = [
        i for i in imgs if not re.search(r'\balt\s*=\s*["\'][^"\']+', i, re.IGNORECASE)
    ]
    links = set()
    for href in re.findall(r'<a\b[^>]*href\s*=\s*["\']([^"\'#]+)', s, re.IGNORECASE):
        u = urljoin(res["url"], html.unescape(href.strip()))
        p = urlsplit(u)
        if p.scheme in ("http", "https") and p.hostname in HOSTS:
            links.add(u.split("#")[0])
    res.update(
        title=one(r"<title[^>]*>(.*?)</title>", s),
        desc=meta(s, "description"),
        robots=meta(s, "robots"),
        canonical=one(r'<link\b[^>]*rel=["\']canonical["\'][^>]*href=["\']([^"\']+)', s)
        or one(r'<link\b[^>]*href=["\']([^"\']+)["\'][^>]*rel=["\']canonical', s),
        og_title=meta(s, "og:title"),
        og_image=meta(s, "og:image"),
        og_url=meta(s, "og:url"),
        h1=h1,
        imgs=len(imgs),
        noalt=len(noalt),
        size=len(s.encode()),
        jsonld=re.findall(
            r'"@type"\s*:\s*"(\w+)"',
            " ".join(
                re.findall(
                    r"<script[^>]*ld\+json[^>]*>(.*?)</script>",
                    s,
                    re.IGNORECASE | re.DOTALL,
                )
            ),
        ),
        micro=sorted(set(re.findall(r'itemtype=["\']https?://schema.org/(\w+)', s))),
        lang=one(r"<html\b[^>]*\blang=[\"']([^\"']+)", s),
        viewport=meta(s, "viewport") is not None,
        phones=sorted(set(re.findall(r'href=["\']tel:([^"\']+)', s)))[:6],
        city=one(r'class="[^"]*(?:city|region|geo)[^"]*"[^>]*>\s*([^<]{3,40})<', s),
        links=sorted(links),
        mixed=len(re.findall(r'(?:src|href)=["\']http://', s)),
    )
    return res


def sitemap_urls():
    idx = get("https://pksmarket.ru/sitemap.xml").get("body") or ""
    if not idx:
        idx = (
            urllib.request.urlopen("https://pksmarket.ru/sitemap.xml", timeout=40)
            .read()
            .decode()
        )
    urls = []
    for sm in re.findall(r"<loc>([^<]+)</loc>", idx):
        x = (
            urllib.request.urlopen(
                urllib.request.Request(sm, headers={"User-Agent": UA}), timeout=40
            )
            .read()
            .decode()
        )
        urls += re.findall(r"<loc>([^<]+)</loc>", x)
    return urls


def main(out):
    sm = sitemap_urls()
    paths = []
    for u in sm + EXTRA:
        p = urlsplit(u).path if u.startswith("http") else u
        if p not in paths:
            paths.append(p)
    jobs = [f"https://{h}{p}" for p in paths for h in HOSTS]
    print("sitemap", len(sm), "paths", len(paths), "requests", len(jobs), flush=True)
    res = []
    with cf.ThreadPoolExecutor(1) as ex:
        for i, r in enumerate(ex.map(lambda u: parse(get(u)), jobs)):
            res.append(r)
            if i % 100 == 0:
                print(i, flush=True)
    # битые внутренние ссылки (только хост Краснодара, без уже проверенных)
    seen = {r["url"] for r in res}
    extra = sorted(
        {
            l
            for r in res
            if r["url"].startswith("https://pksmarket.ru")
            for l in r.get("links", [])
            if l.startswith("https://pksmarket.ru") and l not in seen and "?" not in l
        }
    )
    print("extra links", len(extra), flush=True)
    with cf.ThreadPoolExecutor(1) as ex:
        linkres = [
            {k: v for k, v in r.items() if k != "body"} for r in ex.map(get, extra)
        ]
    json.dump(
        {"sitemap": sm, "pages": res, "links": linkres},
        open(out, "w"),
        ensure_ascii=False,
        indent=0,
    )


if __name__ == "__main__":
    main(sys.argv[1])
