"""Клиент разового REST sabona-specs/v1 (tools/sabona-specs-fix.php) на sabona-crimea.ru.

/usr/bin/python3 -W ignore specs_client.py <действие> [вход.json] > выход.json
Ключ берёт из настроек бриджа (wp_auth), в вывод не пишет.
"""

import json
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[3] / "tools"))
from wp_auth import get_site
from wp_client import WPClient

site = get_site("sabona-crimea")
client = WPClient(site["url"], site["api_key"], timeout=300)
client.api_root = f"{client.base_url}/wp-json/sabona-specs/v1/"
body = json.loads(Path(sys.argv[2]).read_text("utf-8")) if len(sys.argv) > 2 else {}
print(
    json.dumps(client._request("POST", sys.argv[1], json_body=body), ensure_ascii=False)
)
