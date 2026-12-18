#!/usr/bin/env python3
"""Разведка Avanti/AllerBath (только чтение): товары листа на сайте, цены, коллекции, разделы, страницы ИБ 73.

.venv/bin/python avanti/recon.py   → data/reports/avanti_recon.json
"""

from __future__ import annotations

import json
import sys
from pathlib import Path

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE))
sys.path.insert(0, str(HERE.parent / "rush"))
from avanti_data import CATEGORIES, rows
from import_rush import run

OUT = HERE.parent / "data/reports/avanti_recon.json"

PHP = r"""
$db = \Bitrix\Main\Application::getConnection();
$PID = (int) CIBlockProperty::GetList([], ['IBLOCK_ID'=>61, 'CODE'=>'PROP_1240'])->Fetch()['ID'];
$hl = \Bitrix\Highloadblock\HighloadBlockTable::compileEntity(11)->getDataClass();
$found = []; $ids = [];
foreach (array_chunk($D['arts'], 100) as $chunk) {
  $rs = CIBlockElement::GetList([], ['IBLOCK_ID'=>61, '=PROPERTY_CML2_ARTICLE'=>$chunk], false, false,
    ['ID','ACTIVE','NAME','IBLOCK_SECTION_ID','PROPERTY_CML2_ARTICLE','PROPERTY_BRAND','PROPERTY_PROP_1240','PROPERTY_COLLECTION_HL','PROPERTY_IN_STOCK','DETAIL_PICTURE']);
  while ($r = $rs->Fetch()) {
    $id = (int)$r['ID']; $ids[] = $id;
    $prices = []; $rp = CPrice::GetList([], ['PRODUCT_ID'=>$id]);
    while ($p = $rp->Fetch()) $prices[] = [(int)$p['CATALOG_GROUP_ID'], (float)$p['PRICE'], $p['CURRENCY']];
    $prod = CCatalogProduct::GetByID($id);
    $found[] = ['id'=>$id, 'art'=>$r['PROPERTY_CML2_ARTICLE_VALUE'], 'active'=>$r['ACTIVE'], 'name'=>$r['NAME'], 'sec'=>(int)$r['IBLOCK_SECTION_ID'],
      'brand'=>(int)$r['PROPERTY_BRAND_VALUE'], 'enum'=>(int)$r['PROPERTY_PROP_1240_ENUM_ID'], 'enum_v'=>$r['PROPERTY_PROP_1240_VALUE'],
      'hl'=>$r['PROPERTY_COLLECTION_HL_VALUE'], 'stock'=>$r['PROPERTY_IN_STOCK_VALUE'], 'pic'=>(int)$r['DETAIL_PICTURE'],
      'prices'=>$prices, 'qty'=>(float)$prod['QUANTITY'], 'type'=>(int)$prod['TYPE']];
  }
}
// значения списка «Коллекция»: у кого ещё стоят и какие страницы ИБ 73 к ним привязаны
$enums = [];
foreach (array_unique(array_filter(array_column($found, 'enum'))) as $eid) {
  $e = CIBlockPropertyEnum::GetByID($eid);
  $rs = $db->query("SELECT ep.IBLOCK_ELEMENT_ID id FROM b_iblock_element_property ep WHERE ep.IBLOCK_PROPERTY_ID=$PID AND ep.VALUE_ENUM=".(int)$eid);
  $other = []; $all = 0;
  while ($r = $rs->fetch()) { $all++; if (!in_array((int)$r['id'], $ids)) $other[] = (int)$r['id']; }
  $pages = []; $rp = CIBlockElement::GetList([], ['IBLOCK_ID'=>73, 'PROPERTY_collection_connect'=>$eid], false, false, ['ID','NAME','CODE','ACTIVE','PROPERTY_COLLECTIONS_HL','PROPERTY_FABRIC']);
  while ($p = $rp->Fetch()) $pages[] = [(int)$p['ID'], $p['NAME'], $p['CODE'], $p['ACTIVE'], $p['PROPERTY_COLLECTIONS_HL_VALUE'], (int)$p['PROPERTY_FABRIC_VALUE']];
  $enums[$eid] = ['value'=>$e['VALUE'], 'xml'=>$e['XML_ID'], 'sort'=>(int)$e['SORT'], 'all'=>$all, 'other'=>$other, 'pages'=>$pages];
}
// записи справочника «Коллекции»
$hls = [];
foreach (array_unique(array_filter(array_column($found, 'hl'))) as $x) {
  $row = $hl::getList(['filter'=>['=UF_XML_ID'=>$x]])->fetch();
  $rs = CIBlockElement::GetList([], ['IBLOCK_ID'=>61, '=PROPERTY_COLLECTION_HL'=>$x], false, false, ['ID']);
  $other = []; $all = 0;
  while ($r = $rs->Fetch()) { $all++; if (!in_array((int)$r['ID'], $ids)) $other[] = (int)$r['ID']; }
  $pages = []; $rp = CIBlockElement::GetList([], ['IBLOCK_ID'=>73, '=PROPERTY_COLLECTIONS_HL'=>$x], false, false, ['ID','NAME','CODE','ACTIVE','PROPERTY_collection_connect','PROPERTY_FABRIC']);
  while ($p = $rp->Fetch()) $pages[] = [(int)$p['ID'], $p['NAME'], $p['CODE'], $p['ACTIVE'], (int)$p['PROPERTY_COLLECTION_CONNECT_VALUE'], (int)$p['PROPERTY_FABRIC_VALUE']];
  $hls[$x] = ['id'=>(int)$row['ID'], 'name'=>$row['UF_NAME'], 'all'=>$all, 'other'=>$other, 'pages'=>$pages];
}
// чужие товары: бренд и название
$otherIds = [];
foreach ($enums as $e) $otherIds = array_merge($otherIds, $e['other']);
foreach ($hls as $h) $otherIds = array_merge($otherIds, $h['other']);
$others = [];
foreach (array_chunk(array_unique($otherIds), 200) as $chunk) {
  $rs = CIBlockElement::GetList([], ['IBLOCK_ID'=>61, 'ID'=>$chunk], false, false, ['ID','ACTIVE','NAME','IBLOCK_SECTION_ID','PROPERTY_BRAND','PROPERTY_CML2_ARTICLE','PROPERTY_COLLECTION_HL','PROPERTY_PROP_1240']);
  while ($r = $rs->Fetch()) $others[(int)$r['ID']] = [$r['ACTIVE'], (int)$r['PROPERTY_BRAND_VALUE'], (int)$r['IBLOCK_SECTION_ID'], $r['PROPERTY_CML2_ARTICLE_VALUE'], mb_substr($r['NAME'], 0, 80), $r['PROPERTY_COLLECTION_HL_VALUE'], $r['PROPERTY_PROP_1240_VALUE']];
}
// все записи HL и значения списка брендов Avanti/AllerBath + совпадающие по латинице из новых названий
$hlAll = []; $rs = $hl::getList(['select'=>['ID','UF_NAME','UF_XML_ID']]);
while ($r = $rs->fetch()) foreach (array_merge($D['hl_like_all'], ['Avanti', 'AllerBath', 'Аванти']) as $n)
  if (mb_stripos($r['UF_NAME'], $n) !== false) { $hlAll[(int)$r['ID']] = [$r['UF_NAME'], $r['UF_XML_ID']]; break; }
$enumAll = []; $re = CIBlockPropertyEnum::GetList(['VALUE'=>'ASC'], ['PROPERTY_ID'=>$PID]);
while ($e = $re->Fetch()) foreach ($D['hl_like_all'] as $n) if (mb_stripos($e['VALUE'], $n) !== false) {
  $enumAll[(int)$e['ID']] = [$e['VALUE'], $e['XML_ID'], (int)$db->queryScalar("SELECT COUNT(*) FROM b_iblock_element_property WHERE IBLOCK_PROPERTY_ID=$PID AND VALUE_ENUM=".(int)$e['ID'])]; break; }
// разделы: ID, свойства умного фильтра
$secs = [];
foreach ($D['secs'] as $code) {
  $s = CIBlockSection::GetList([], ['IBLOCK_ID'=>61, '=CODE'=>$code], false, ['ID','CODE','NAME','IBLOCK_SECTION_ID'])->Fetch();
  if (!$s) { $secs[$code] = null; continue; }
  $f = [];
  foreach (CIBlockSectionPropertyLink::GetArray(61, $s['ID']) as $pid => $l) if ($l['SMART_FILTER'] === 'Y') {
    $p = CIBlockProperty::GetByID($pid)->Fetch(); $f[] = [(int)$pid, $p['CODE'], $p['NAME'], $l['DISPLAY_TYPE'] ?? ''];
  }
  $secs[$code] = ['id'=>(int)$s['ID'], 'name'=>$s['NAME'], 'parent'=>(int)$s['IBLOCK_SECTION_ID'], 'filter'=>$f];
}
// образцы: все непустые свойства у пары существующих товаров
$samples = [];
foreach ($D['samples'] as $art) {
  $r = CIBlockElement::GetList([], ['IBLOCK_ID'=>61, '=PROPERTY_CML2_ARTICLE'=>$art], false, false, ['ID'])->Fetch();
  if (!$r) continue;
  $pr = [];
  $rp = CIBlockElement::GetProperty(61, $r['ID'], [], []);
  while ($p = $rp->Fetch()) if ($p['VALUE'] !== null && $p['VALUE'] !== '' && $p['VALUE'] !== false)
    $pr[] = [$p['CODE'], $p['NAME'], $p['PROPERTY_TYPE'], $p['VALUE_ENUM'] ?: (is_array($p['VALUE']) ? json_encode($p['VALUE'], JSON_UNESCAPED_UNICODE) : mb_substr($p['VALUE'], 0, 80))];
  $samples[$art] = ['id'=>(int)$r['ID'], 'props'=>$pr];
}
$groups = []; $rs = CCatalogGroup::GetList([], []); while ($g = $rs->Fetch()) $groups[] = [(int)$g['ID'], $g['NAME'], $g['BASE']];
echo json_encode(['found'=>$found, 'enums'=>$enums, 'hls'=>$hls, 'others'=>$others, 'hl_all'=>$hlAll, 'enum_all'=>$enumAll, 'secs'=>$secs, 'samples'=>$samples, 'groups'=>$groups], JSON_UNESCAPED_UNICODE);
"""


def main() -> None:
    rs = rows()
    arts = sorted(
        {a for r in rs for a in (r["site_article"], r["src_article"], r["article"])}
    )
    latin = sorted(
        {r["collection"].split("/")[-1].strip() for r in rs if "/" in r["collection"]}
    )
    secs = sorted({c for p in {r["path"] for r in rs} for c in CATEGORIES[p]})
    samples = [
        next(r["site_article"] for r in rs if r["path"].endswith(t) and r["row"] < 186)
        for t in (
            "Зеркала",
            "Тумбы с раковиной",
            "Напольные унитазы",
            "Пеналы, шкафы, стеллажи",
        )
    ]
    res = run(
        PHP,
        {
            "arts": arts,
            "hl_like_all": latin,
            "secs": secs,
            "samples": samples,
        },
    )
    OUT.write_text(json.dumps(res, ensure_ascii=False, indent=1), encoding="utf-8")
    print("найдено", len(res["found"]), "→", OUT)


if __name__ == "__main__":
    main()
