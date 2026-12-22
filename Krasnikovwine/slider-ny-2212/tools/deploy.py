"""НГ-замена слайдов главной krasnikovwine.ru 22.12.2026 через run_php_once (логика — slides.php).

python3 Krasnikovwine/slider-ny-2212/tools/deploy.py dry       — только проверки состояния
python3 Krasnikovwine/slider-ny-2212/tools/deploy.py apply     — заменить конфеты и вино, добавить Winter, выключить Оранж
python3 Krasnikovwine/slider-ny-2212/tools/deploy.py rollback  — вернуть как было (картинки из kw_slides_backup_20261222)
"""

import base64
import json
import os
import subprocess
import sys
import tempfile
from pathlib import Path

HERE = Path(__file__).resolve().parent
IMG = HERE.parent / "img"
BRIDGE = HERE.parent.parent.parent / "bitrix_bridge_cursor_compiled"
JAG = "/catalog/idei_dlya_podarkov/alkogol/yagermayster_vinter_edishn_liker_desertnyy_0_7_l_21214/"


def b64(name):
    return base64.b64encode((IMG / name).read_bytes()).decode()


def main():
    mode = sys.argv[1] if len(sys.argv) > 1 else ""
    if mode not in ("dry", "apply", "rollback"):
        sys.exit(__doc__)
    # src / md5 — состояние на бою 22.12.2026 (md5 = копии в ../orig)
    data = {
        "mode": mode,
        "off": {"id": 19079, "src": "/upload/iblock/47b/s7e86fgmkh08yq1mv0a0vf4so1d04dbp.jpg", "link": "/catalog/likery/"},
        "replace": [
            {
                "id": 19121,
                "name": "Конфеты на праздник",
                "link": "/catalog/bakaleya/konfety/",
                "src": "/upload/iblock/3fc/vsjatepkv9xfv80ve4go7rqka4m9s1hf.webp",
                "md5": "22a53eb8a0b47079b9f512bdf5899c61",
                "file": "krasnikov-konfety-prazdnik.webp",
                "b64": b64("konfety-prazdnik.webp"),
            },
            {
                "id": 19302,
                "name": "Вино к празднику",
                "link": "/catalog/vino/",
                "src": "/upload/iblock/cac/710ga2p2viq2awrjblt881ywph1rvgi4.jpg",
                "md5": "aaad5ebbb1bbe1ee7bdd7d185100e20b",
                "file": "krasnikov-vino-k-prazdniku.webp",
                "b64": b64("vino-k-prazdniku.webp"),
            },
        ],
        "add": {
            "code": "jagermeister-winter-edition",
            "name": "Jägermeister Winter Edition",
            "link": JAG,
            "product_code": JAG.rstrip("/").rsplit("/", 1)[1],
            "file": "krasnikov-jagermeister-winter.webp",
            "b64": b64("jagermeister-winter.webp"),
        },
    }
    php = (HERE / "slides.php").read_text(encoding="utf-8").replace("__DATA__", base64.b64encode(json.dumps(data).encode()).decode())
    with tempfile.TemporaryDirectory() as tmp:
        script = os.path.join(tmp, "kw_slides.php")
        Path(script).write_text(php, encoding="utf-8")
        subprocess.run([sys.executable, "tools/run_php_once.py", ".env.krasnikovwine", "/include", script], cwd=BRIDGE, check=True)


main()
