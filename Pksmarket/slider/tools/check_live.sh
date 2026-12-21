#!/bin/bash
# Живая проверка слайдера на трёх городах: компьютер 1440 и телефон 390
cd "$(dirname "$0")/.."
for h in pksmarket.ru simferopol.pksmarket.ru mariupol.pksmarket.ru; do
  n=${h%%.*}
  node tools/preview.mjs "https://$h/" 1440 "shots/live-$n-1440" "" live > /tmp/pks-live.json
  python3 tools/report.py "$h" < /tmp/pks-live.json
  sleep 4
  node tools/preview.mjs "https://$h/" 390 "shots/live-$n-390" mobile live > /tmp/pks-live.json
  python3 tools/report.py "$h" < /tmp/pks-live.json
  sleep 4
done
