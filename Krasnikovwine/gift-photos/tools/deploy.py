"""Фото подарочных корзин и гриссини на krasnikovwine.ru (каталог ИБ 4) через run_php_once.

python3 Krasnikovwine/gift-photos/tools/deploy.py [--dry | --rollback]
  Картинки — gift-photos/img/, старое фото гриссини — gift-photos/orig/ (для отката).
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
GP = HERE.parent
BRIDGE = GP.parent.parent / "bitrix_bridge_cursor_compiled"
OLD_GRISSINI = "orig/grissini-old-d0m8if29z9vtern1cx4suh1tgnrwm0zi.png"

EMPTY = {"preview": 0, "detail": 0, "more": 0}
# id, символьный код, снимки (первый — основное фото, при двух оба идут в MORE_PHOTO), состояние до
ITEMS = [
    (20050, "korzina_podarochnaya_sanki", ["img/sanki.jpg", "img/sanki-2.jpg"], EMPTY),
    (20049, "korzina_podarochnaya_ded_moroz_malaya", ["img/ded-moroz.jpg"], EMPTY),
    (20048, "korzina_podarochnaya_ded_moroz_bolshaya", ["img/ded-moroz.jpg"], EMPTY),
    (20046, "korzina_podarochnaya_malaya", ["img/malaya.jpg"], EMPTY),
    (20045, "korzina_podarochnaya_srednyaya", ["img/srednyaya.jpg"], EMPTY),
    (20047, "korzina_podarochnaya_mini", ["img/mini.jpg"], EMPTY),
    (
        20044,
        "korzina_podarochnaya_bolshaya",
        ["img/bolshaya.jpg", "img/bolshaya-2.jpg"],
        EMPTY,
    ),
    (
        20259,
        "kazarinaldi_grissini_mini_s_kartofelem_i_rozmarinom_100_gr",
        ["img/grissini.jpg"],
        {"preview": 45825, "detail": 45826, "more": 0},
    ),
]

mode = (
    "rollback"
    if "--rollback" in sys.argv
    else "dry"
    if "--dry" in sys.argv
    else "apply"
)
keys = {k for _, _, photos, _ in ITEMS for k in photos} | {OLD_GRISSINI}
images = {}
for k in sorted(keys):
    b = (GP / k).read_bytes()
    images[k] = {"md5": hashlib.md5(b).hexdigest(), "b64": base64.b64encode(b).decode()}
items = [
    {
        "id": i,
        "code": c,
        "photos": p,
        "before": before,
        "after": {"more": len(p) if len(p) > 1 else 0},
        **({"restore": OLD_GRISSINI} if before["detail"] else {}),
    }
    for i, c, p, before in ITEMS
]
data = json.dumps({"mode": mode, "images": images, "items": items})
php = (HERE / "install.php").read_text(encoding="utf-8").replace("__DATA__", data, 1)
with tempfile.TemporaryDirectory() as tmp:
    script = os.path.join(tmp, "kw_gift_photos.php")
    Path(script).write_text(php, encoding="utf-8")
    print(f"скрипт {len(php) // 1024} КБ, режим {mode}")
    subprocess.run(
        [
            sys.executable,
            "tools/run_php_once.py",
            ".env.krasnikovwine",
            "/include",
            script,
        ],
        cwd=BRIDGE,
        check=True,
    )
