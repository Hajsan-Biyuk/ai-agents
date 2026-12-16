"""Сухой прогон AttributeMapper на бою (ничего не пишет): колонка → свойство, новые значения списков."""

import json
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
sys.path.insert(0, str(Path(__file__).resolve().parents[2] / "Atrium-roznica/tools"))
from bridge import php
from rush_data import load_products

ps = load_products(Path(sys.argv[1]))
pairs = sorted({(k, v) for p in ps for k, v in p["attributes"].items() if v})
code = (
    r"""
CModule::IncludeModule('iblock'); CModule::IncludeModule('catalog');
require_once $_SERVER['DOCUMENT_ROOT'].'/local/php_interface/atrium_import/AtriumImporter.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/local/php_interface/atrium_import/AttributeMapper.php';
$imp = new AtriumImporter(['iblock_id'=>61]);
$color = Closure::bind(function($l){ return $this->resolveColorRef2($l); }, $imp, AtriumImporter::class);
$m = new AtriumAttributeMapper(61, true, $color);
$pairs = json_decode(base64_decode('"""
    + __import__("base64")
    .b64encode(json.dumps(pairs, ensure_ascii=False).encode())
    .decode()
    + r"""'), true);
$meta = [];
foreach ($pairs as [$name, $val]) {
  $props = $m->map([$name => $val], ['supplier'=>'rush']);
  $unk = $m->getUnknown(); $clr = $m->getClearCodes();
  echo json_encode(['n'=>$name,'v'=>$val,'p'=>$props,'u'=>$unk,'c'=>$clr], JSON_UNESCAPED_UNICODE), "\n";
  foreach ($props as $c=>$x) $meta[$c] = 1;
}
foreach (array_keys($meta) as $c) { $p = CIBlockProperty::GetList([], ['IBLOCK_ID'=>61,'CODE'=>$c])->Fetch();
  echo json_encode(['meta'=>$c, 'id'=>$p['ID']??0, 'name'=>$p['NAME']??'НОВОЕ', 't'=>$p['PROPERTY_TYPE']??'', 'ut'=>$p['USER_TYPE']??'', 'mult'=>$p['MULTIPLE']??'', 'active'=>$p['ACTIVE']??''], JSON_UNESCAPED_UNICODE), "\n"; }
"""
)
Path(sys.argv[2]).write_text(php(code), encoding="utf-8")
