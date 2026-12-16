#!/bin/bash
# Адрес только для курьера + без оферты, goroddverei34.ru: ./pickup_offer.sh check|apply|rollback
set -euo pipefail
mode="${1:?check|apply|rollback}"
here="$(cd "$(dirname "$0")" && pwd)"
tmp="$(mktemp -t gd_pickup).php"
trap 'rm -f "$tmp"' EXIT
sed "s/__MODE__/$mode/" "$here/pickup_offer.php" >"$tmp"
cd "$here/../../bitrix_bridge_cursor_compiled"
python3 -I tools/run_php_once.py .env.goroddverei34 /include "$tmp"
