"""Слайды «Собрать подарочный набор» на krasnikovwine.ru через run_php_once (бридж не пишет index.php).

python3 Krasnikovwine/slider-gift/tools/deploy.py files [--dry]   — index.php, слайдер, окно, CSS (+ свойство BTN_TEXT)
python3 Krasnikovwine/slider-gift/tools/deploy.py files --rollback — вернуть 4 файла из kw_gift_backup_20261221
python3 Krasnikovwine/slider-gift/tools/deploy.py slides [--off]  — добавить три слайда / выключить их
"""

import base64
import hashlib
import json
import os
import subprocess
import sys
import tempfile
from pathlib import Path

HERE = Path(__file__).resolve().parent
KW = HERE.parent.parent
BRIDGE = KW.parent / "bitrix_bridge_cursor_compiled"
TPL = "/bitrix/templates/eshop_bootstrap_v4"

# путь на сайте → md5 оригинала на бою 21.12.2026 (разведка slider-gift/orig/recon.txt)
FILES = {
    "/index.php": "70fb493cfe01fab320660656390d4ee5",
    TPL + "/components/bitrix/news.list/fv_main_slider/template.php": "cee8e9b081e58870a8f5ed44791ac9b6",
    TPL + "/footer.php": "493c1ec89dd1c2e16de0ffb3aa53aff2",
    TPL + "/css/add_style.css": "3d6533518d644cc91c954524b213756e",
}
SLIDES = [
    ("gift-ny-1", "Подарки со вкусом", "1-gift-basket.jpg"),
    ("gift-ny-2", "Праздник в каждой детали", "2-emerald-basket.jpg"),
    ("gift-ny-3", "Особенный подарок", "3-decorated-bottles.jpg"),
]


def run(php_file, payload):
    php = (HERE / php_file).read_text(encoding="utf-8").replace("__DATA__", base64.b64encode(json.dumps(payload).encode()).decode())
    with tempfile.TemporaryDirectory() as tmp:
        script = os.path.join(tmp, "kw_gift.php")
        Path(script).write_text(php, encoding="utf-8")
        subprocess.run([sys.executable, "tools/run_php_once.py", ".env.krasnikovwine", "/include", script], cwd=BRIDGE, check=True)


def main():
    what = sys.argv[1]
    if what == "files":
        files = []
        for path, orig in FILES.items():
            data = (KW / path.lstrip("/")).read_bytes()
            files.append({"path": path, "orig": orig, "md5": hashlib.md5(data).hexdigest(), "b64": base64.b64encode(data).decode()})
        mode = "rollback" if "--rollback" in sys.argv else "dry" if "--dry" in sys.argv else "apply"
        run("files.php", {"mode": mode, "files": files})
    elif what == "slides":
        slides = [
            {"code": c, "name": n, "file": "krasnikov-" + f, "b64": base64.b64encode((HERE.parent / "img" / f).read_bytes()).decode()}
            for c, n, f in SLIDES
        ]
        run("slides.php", {"mode": "off" if "--off" in sys.argv else "add", "slides": slides})
    else:
        sys.exit(__doc__)


main()
