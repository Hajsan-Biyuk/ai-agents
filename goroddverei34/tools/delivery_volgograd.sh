#!/bin/bash
# Доставка goroddverei34.ru по Волгограду/Волжскому: ./delivery_volgograd.sh check|apply|rollback
set -euo pipefail
mode="${1:?check|apply|rollback}"
here="$(cd "$(dirname "$0")" && pwd)"
tmp="$(mktemp -t gd_delivery).php"
trap 'rm -f "$tmp"' EXIT
sed "s/__MODE__/$mode/" "$here/delivery_volgograd.php" >"$tmp"
cd "$here/../../bitrix_bridge_cursor_compiled"
python3 -I tools/run_php_once.py .env.goroddverei34 /include "$tmp"
