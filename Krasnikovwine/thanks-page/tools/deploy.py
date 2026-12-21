"""Страница «Спасибо» на krasnikovwine.ru через run_php_once (бридж не пишет корень сайта).

python3 Krasnikovwine/thanks-page/tools/deploy.py [--dry | --rollback]
  /spasibo/index.php + /spasibo исключён из карты сайта. app.js и add_style.css — бриджем (file-patch).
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

page = (KW / "spasibo" / "index.php").read_bytes()
mode = "rollback" if "--rollback" in sys.argv else "dry" if "--dry" in sys.argv else "apply"
payload = {"mode": mode, "page_md5": hashlib.md5(page).hexdigest(), "page_b64": base64.b64encode(page).decode()}
php = (HERE / "install.php").read_text(encoding="utf-8").replace("__DATA__", base64.b64encode(json.dumps(payload).encode()).decode())
with tempfile.TemporaryDirectory() as tmp:
    script = os.path.join(tmp, "kw_thanks.php")
    Path(script).write_text(php, encoding="utf-8")
    subprocess.run([sys.executable, "tools/run_php_once.py", ".env.krasnikovwine", "/include", script], cwd=BRIDGE, check=True)
