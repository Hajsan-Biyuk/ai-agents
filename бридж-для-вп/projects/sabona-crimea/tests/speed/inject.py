"""Вставляет вывод harness.php в сохранённый HTML так, как это сделает WordPress.

python3 inject.py страница-с-сайта.html страница-с-плагином.html
Правила форм берёт из /tmp/sabona/html/schema-<id>.json (скачать с /wp-json/contact-form-7/v1/contact-forms/<id>/feedback/schema).
"""

import json
import re
import subprocess
import sys
from pathlib import Path

HERE = Path(__file__).resolve().parent
PLUGIN = HERE.parent.parent / "mu-plugins" / "sabona-speed.php"


def must(cond, what):
    if not cond:
        raise SystemExit("не нашёл " + what)


src, dst = Path(sys.argv[1]), Path(sys.argv[2])
h = src.read_text(encoding="utf-8")
ids = list(dict.fromkeys(re.findall(r'id="wpcf7-f(\d+)-', h)))
out = json.loads(
    subprocess.check_output(
        ["php", str(HERE / "harness.php"), str(PLUGIN), ",".join(ids)]
    )
)
inl = out["inline"]
# CF7: before-код дописывается в тот же <script id="contact-form-7-js-before">
m = re.search(r'(<script id="contact-form-7-js-before">.*?)(</script>)', h, re.DOTALL)
must(m, "cf7 before")
h = (
    h[: m.end(1)]
    + "\n"
    + "\n".join(inl["contact-form-7"]["before"])
    + "\n"
    + h[m.end(1) :]
)
# wp_footer(1) печатается раньше скриптов подвала
i = h.find('<script id="swv-js"')
must(i > 0, "swv-js")
h = h[:i] + out["footer"]["cf7_schemas"] + h[i:]
# personal_js — после скриптов подвала (wp_footer 100)
i = h.rfind("</body>")
must(i > 0, "</body>")
h = h[:i] + out["footer"]["personal_js"] + h[i:]
m = re.search(r'<script id="advanced-reviews-script-js"[^>]*></script>', h)
must(m, "reviews js")
h = (
    h[: m.end()]
    + '\n<script id="advanced-reviews-script-js-after">'
    + "\n".join(inl["advanced-reviews-script"]["after"])
    + "</script>"
    + h[m.end() :]
)
m = re.search(r'<script[^>]*id="xoo-wsc-main-js-js"', h)
must(m, "xoo js")
h = (
    h[: m.start()]
    + '<script id="xoo-wsc-main-js-js-before">'
    + "\n".join(inl["xoo-wsc-main-js"]["before"])
    + "</script>\n"
    + h[m.start() :]
)
dst.write_text(h, encoding="utf-8")
print(
    dst, "формы", ids, "вставлено байт", {k: len(v) for k, v in out["footer"].items()}
)
