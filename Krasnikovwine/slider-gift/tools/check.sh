#!/bin/bash
# Проверка главной и пары страниц: код, слайды/кнопки слайдера, окно #modal-gift, следы ошибок PHP. По одному запросу.
for u in / /catalog/vino/ /news/; do
	h=$(curl -s -m 30 -A 'Mozilla/5.0 (Macintosh) SheerCheck' -o /tmp/kwg/page.html -w '%{http_code} %{time_total}s' "https://krasnikovwine.ru$u?kwchk=$RANDOM")
	s=$(python3 - <<'PY'
import re
t = open('/tmp/kwg/page.html', encoding='utf-8', errors='replace').read()
ul = re.search(r'<ul class="slider-billbord">(.*?)</ul>', t, re.S)
items = re.findall(r'<a href="([^"]*)" class="(btn-main[^"]*)"(?: service="[^"]*")?>([^<]*)</a>', ul.group(1)) if ul else []
err = re.findall(r'(Fatal error|Parse error|Warning:|Notice:|Deprecated:)', t)
print('слайдов', len(items), '| кнопки', ' / '.join(sorted({f'{x[2]}→{x[0][:20]}' for x in items}))[:300] if items else '', '| modal-gift', t.count('id="modal-gift"'), '| ошибки PHP', len(err), '| байт', len(t))
PY
)
	echo "$u $h | $s"
	sleep 1
done
