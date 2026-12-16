"""Разведка Rush (только чтение): артикулы на сайте, разделы, свойства фильтра."""

import json
import sys
from pathlib import Path

import openpyxl

sys.path.insert(0, str(Path(__file__).resolve().parents[2] / "Atrium-roznica/tools"))
from bridge import php

ws = openpyxl.load_workbook(sys.argv[1], data_only=True).worksheets[0]
arts = [str(r[0]).strip() for r in ws.iter_rows(min_row=54, values_only=True) if r[0]]
code = (
    r"""
CModule::IncludeModule('iblock'); CModule::IncludeModule('catalog');
$arts = json_decode('"""
    + json.dumps(arts).replace("'", "\\'")
    + r"""', true);
$out = ['found'=>[], 'sections'=>[], 'props'=>[]];
$rs = CIBlockElement::GetList([], ['IBLOCK_ID'=>61, 'PROPERTY_CML2_ARTICLE'=>$arts], false, false, ['ID','NAME','ACTIVE','IBLOCK_SECTION_ID','PROPERTY_CML2_ARTICLE','DETAIL_PAGE_URL']);
while ($r = $rs->GetNext()) $out['found'][] = [$r['ID'], $r['~PROPERTY_CML2_ARTICLE_VALUE'], $r['ACTIVE'], $r['IBLOCK_SECTION_ID'], $r['DETAIL_PAGE_URL']];
$codes = ['dlya-kukhni','dlya-rakoviny','dlya-vanny','smesitel-s-gigienicheskim-dushem','dlya-rakoviny-chashi','dushevye-sistemy-d','dlya-dusha'];
$rs = CIBlockSection::GetList([], ['IBLOCK_ID'=>61, 'CODE'=>$codes], false, ['ID','CODE','NAME','IBLOCK_SECTION_ID','DEPTH_LEVEL']);
while ($s = $rs->Fetch()) {
  $links = CIBlockSectionPropertyLink::GetArray(61, $s['ID']);
  $f = [];
  foreach ($links as $pid=>$l) if ($l['SMART_FILTER']=='Y') $f[] = $pid;
  $cnt = CIBlockElement::GetList([], ['IBLOCK_ID'=>61,'SECTION_ID'=>$s['ID'],'INCLUDE_SUBSECTIONS'=>'Y','ACTIVE'=>'Y'], []);
  $out['sections'][] = $s + ['filter'=>$f, 'active_cnt'=>$cnt];
}
$rs = CIBlockProperty::GetList(['SORT'=>'ASC'], ['IBLOCK_ID'=>61]);
while ($p = $rs->Fetch()) $out['props'][$p['ID']] = [$p['CODE'],$p['NAME'],$p['PROPERTY_TYPE'],$p['MULTIPLE'],$p['ACTIVE'],$p['USER_TYPE'],$p['SMART_FILTER'],$p['SORT']];
echo json_encode($out, JSON_UNESCAPED_UNICODE);
"""
)
out = php(code)
Path(sys.argv[2]).write_text(out[out.index("{") :], encoding="utf-8")
print("ok", len(out))
