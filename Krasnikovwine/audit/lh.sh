#!/bin/bash
# Lighthouse 12 (моб. и ПК), 2 прогона на страницу: bash lh.sh <папка> [страницы...]; итог — python3 lhsum.py <папка>
export CHROME_PATH="/Applications/Google Chrome.app/Contents/MacOS/Google Chrome"
S=https://krasnikovwine.ru
OUT=${1:?папка}; shift; mkdir -p "$OUT"
url() { case $1 in
  home_m|home_d) echo "$S/";;
  catalog_m) echo "$S/catalog/vino/";;
  section_m) echo "$S/catalog/vino/frantsiya_vino/";;
  card_m|card_d) echo "$S/catalog/vino/rossiya_vine/krym_vine/usadba_zeybel_merlo_vino_sukhoe_krasnoe_0_75_l_4011/";;
  news_m) echo "$S/news/kak_vybrat_vino_chto_chitat_na_etiketke_i_kak_ne_oshibitsya_so_vkusom/";;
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
