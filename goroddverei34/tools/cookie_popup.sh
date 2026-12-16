#!/bin/bash
# Окно cookie goroddverei34.ru: ./cookie_popup.sh check|apply|rollback
set -euo pipefail
mode="${1:?check|apply|rollback}"
here="$(cd "$(dirname "$0")" && pwd)"
tmp="$(mktemp -t gd_cookie).php"
trap 'rm -f "$tmp"' EXIT
sed "s/__MODE__/$mode/" "$here/cookie_popup.php" >"$tmp"
cd "$here/../../bitrix_bridge_cursor_compiled"
python3 -I tools/run_php_once.py .env.goroddverei34 /include "$tmp"
