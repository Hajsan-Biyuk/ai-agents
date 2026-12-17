#!/bin/bash
# Lighthouse 12 (моб. и ПК), 2 прогона на страницу: bash lh.sh <папка> [страницы...]; итог — python3 lhsum.py <папка>
export CHROME_PATH="/Applications/Google Chrome.app/Contents/MacOS/Google Chrome"
S=https://pksmarket.ru
OUT=${1:?папка}; shift; mkdir -p "$OUT"
url() { case $1 in
  home_m|home_d) echo "$S/";;
  catalog_m) echo "$S/catalog/";;
  section_m) echo "$S/catalog/gipsokartonnye-materialy/gipsokarton/";;
  card_m|card_d) echo "$S/catalog/gipsokartonnye-materialy/gipsokarton/khabez/gipsokarton-standartnyy-2500kh1200kh12-5-mm-51-sht-pal-khabez/";;
  news_m) echo "https://simferopol.pksmarket.ru/";;
  v2_m|v2_d) echo "$S/catalog/gipsokartonnye-materialy/gipsokarton/khabez/gipsokarton-standartnyy-2500kh1200kh9-5-mm-63-sht-pal-khabez/";;
esac; }
PAGES=${*:-home_m catalog_m section_m card_m news_m home_d card_d}
for p in $PAGES; do
  u=$(url "$p"); pre=""; [[ $p == *_d ]] && pre="--preset=desktop"
  for i in 1 2; do
    curl -s -o /dev/null "$u"
    npx -y lighthouse@12 "$u" --quiet --only-categories=performance $pre --chrome-flags="--headless=new --no-sandbox" \
      --output=json --output-path="$OUT/${p}_$i.json" >/dev/null 2>"$OUT/${p}_$i.err"
    echo "$p $i done $?"
  done
done
