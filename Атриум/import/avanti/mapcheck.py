#!/usr/bin/env python3
"""Сухой прогон AttributeMapper на бою (ничего не пишет): колонка → свойство у новых товаров, сверка с фильтрами разделов.

.venv/bin/python avanti/mapcheck.py
"""

import json
import sys
from pathlib import Path

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE))
sys.path.insert(0, str(HERE.parent / "rush"))
from avanti_data import is_new, photos_of, product, rows
from import_rush import run

ps = [product(r, photos_of(r)) for r in rows() if is_new(r)]
pairs = sorted({(k, v) for p in ps for k, v in p["attributes"].items()})
res = run(
    r"""
require_once $DR.'/local/php_interface/atrium_import/AtriumImporter.php';
require_once $DR.'/local/php_interface/atrium_import/AttributeMapper.php';
$imp = new AtriumImporter(['iblock_id'=>61]);
$color = Closure::bind(function($l){ return $this->resolveColorRef2($l); }, $imp, AtriumImporter::class);
$m = new AtriumAttributeMapper(61, true, $color);
$out = []; $codes = [];
foreach ($D['pairs'] as [$name, $val]) {
  $props = $m->map([$name => $val], ['supplier'=>'allerbath']);
  $out[] = ['n'=>$name, 'v'=>$val, 'p'=>$props, 'u'=>$m->getUnknown()];
  foreach ($props as $c => $x) $codes[$c] = 1;
}
$meta = [];
foreach (array_keys($codes) as $c) { $p = CIBlockProperty::GetList([], ['IBLOCK_ID'=>61, 'CODE'=>$c])->Fetch();
  $meta[$c] = $p ? [(int)$p['ID'], $p['NAME'], $p['PROPERTY_TYPE'], $p['MULTIPLE']] : null; }
echo json_encode(['pairs'=>$out, 'meta'=>$meta], JSON_UNESCAPED_UNICODE);
""",
    {"pairs": pairs},
)
recon = json.loads(
    (HERE.parent / "data/reports/avanti_recon.json").read_text(encoding="utf-8")
)
filt = {c: {f[0] for f in s["filter"]} for c, s in recon["secs"].items() if s}
filt["penaly-i-shkafy"] = set()  # раздел 477 — в recon не попал, фильтр сверён вручную
by_col: dict[str, set] = {}
for x in res["pairs"]:
    by_col.setdefault(x["n"], set()).update(
        x["p"].keys() if isinstance(x["p"], dict) else []
    )
    if x["u"]:
        print("НЕЗНАКОМОЕ:", x["n"], x["v"], x["u"])
for col, codes in sorted(by_col.items()):
    print(
        f"{col:32} → {[(c, *(res['meta'].get(c) or ['НОВОЕ'])) for c in sorted(codes)]}"
    )
# свойство фильтра раздела, а пишем в другое
for p in ps:
    sec = p["sections"][0][-1]
    for col in p["attributes"]:
        for c in by_col.get(col, ()):
            pid = (res["meta"].get(c) or [0])[0]
            if filt.get(sec) and pid not in filt[sec]:
                print("не в фильтре раздела", sec, col, c, pid)
