#!/usr/bin/env python3
"""
18.12: коллекции Rush — как в файле поставщика («Симпл (Simple)», «PALM»), а не латиница из скобок,
которую срезал импорт 16.12. Касается новых товаров (строки 54+), у которых название в файле другое.

  .venv/bin/python rush/fix_collections.py <xlsx> recon   — только чтение: кто ещё пользуется значениями
  .venv/bin/python rush/fix_collections.py <xlsx> dry     — те же проверки и план, без записи
  .venv/bin/python rush/fix_collections.py <xlsx> apply   — переименовать (повторный запуск ничего не меняет)

Что меняется (ID, коды и адреса страниц — нет):
  «Коллекция» (список PROP_1240) — крошки, «Товары из этой коллекции»;
  справочник HL 11 «Rush: X» — строка «Коллекция» в карточке и фильтр «Коллекции»;
  страница ИБ 73 «Коллекция Rush X».
Старые названия — в журнале отката STATE["collections_renamed"].
"""

from __future__ import annotations

import json
import re
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
from import_rush import load_state, run, save_state
from rush_data import load_products


def old_name(raw: str) -> str:
    """Как называл импорт 16.12: «Маврикий (Mauritius)» → «Mauritius», PALM → Palm, Victoria → VICTORIA."""
    m = re.search(r"\(([A-Za-z][A-Za-z .\-]*)\)\s*$", raw)
    raw = m.group(1).strip() if m else raw
    return {"PALM": "Palm", "Victoria": "VICTORIA"}.get(raw, raw)


def changes(products: list[dict]) -> list[dict]:
    state = load_state()
    out = []
    for p in products:
        new = p["collection_name"]
        old = old_name(new)
        if new and old != new:
            out.append(
                {
                    "id": state["ids"][p["article"]],
                    "art": p["article"],
                    "old": old,
                    "new": new,
                    "xml": state["collection_xml"][old],
                }
            )
    return out


RECON_PHP = r"""
$ids = array_column($D['items'], 'id');
$pe = CIBlockProperty::GetList([], ['IBLOCK_ID'=>61, 'CODE'=>'PROP_1240'])->Fetch();
$hl = \Bitrix\Highloadblock\HighloadBlockTable::compileEntity(11)->getDataClass();
$db = \Bitrix\Main\Application::getConnection();
$cur = [];
foreach ($ids as $id) {
  $r = CIBlockElement::GetList([], ['IBLOCK_ID'=>61, 'ID'=>$id], false, false, ['ID','PROPERTY_PROP_1240','PROPERTY_COLLECTION_HL'])->Fetch();
  $cur[$id] = [(int)$r['PROPERTY_PROP_1240_ENUM_ID'], $r['PROPERTY_PROP_1240_VALUE'], $r['PROPERTY_COLLECTION_HL_VALUE']];
}
$enums = []; $xmls = [];
foreach ($cur as $c) { $enums[$c[0]] = 1; $xmls[$c[2]] = 1; }
$byEnum = [];
foreach (array_keys($enums) as $eid) {
  // все товары с этим значением, кроме наших — с брендом
  $rs = $db->query("SELECT ep.IBLOCK_ELEMENT_ID id, e.ACTIVE, e.NAME FROM b_iblock_element_property ep JOIN b_iblock_element e ON e.ID=ep.IBLOCK_ELEMENT_ID
    WHERE ep.IBLOCK_PROPERTY_ID=".(int)$pe['ID']." AND ep.VALUE_ENUM=".(int)$eid);
  $all = 0; $other = [];
  while ($r = $rs->fetch()) { $all++; if (!in_array((int)$r['id'], $ids)) $other[] = [(int)$r['id'], $r['ACTIVE'], mb_substr($r['NAME'], 0, 90)]; }
  $en = CIBlockPropertyEnum::GetByID($eid);
  $pages = []; $rp = CIBlockElement::GetList([], ['IBLOCK_ID'=>73, 'PROPERTY_collection_connect'=>$eid], false, false, ['ID','NAME','CODE','ACTIVE']);
  while ($p = $rp->Fetch()) $pages[] = [(int)$p['ID'], $p['NAME'], $p['CODE'], $p['ACTIVE']];
  $byEnum[$eid] = ['value'=>$en['VALUE'], 'xml'=>$en['XML_ID'], 'all'=>$all, 'other_n'=>count($other), 'other'=>array_slice($other, 0, 8), 'pages'=>$pages];
}
$byXml = [];
foreach (array_keys($xmls) as $x) {
  $row = $hl::getList(['filter'=>['=UF_XML_ID'=>$x]])->fetch();
  $rs = CIBlockElement::GetList([], ['IBLOCK_ID'=>61, '=PROPERTY_COLLECTION_HL'=>$x], false, false, ['ID','ACTIVE','NAME']);
  $all = 0; $other = [];
  while ($r = $rs->Fetch()) { $all++; if (!in_array((int)$r['ID'], $ids)) $other[] = [(int)$r['ID'], $r['ACTIVE'], mb_substr($r['NAME'], 0, 90)]; }
  $pages = []; $rp = CIBlockElement::GetList([], ['IBLOCK_ID'=>73, '=PROPERTY_COLLECTIONS_HL'=>$x], false, false, ['ID','NAME','CODE','ACTIVE']);
  while ($p = $rp->Fetch()) $pages[] = [(int)$p['ID'], $p['NAME'], $p['CODE'], $p['ACTIVE']];
  $byXml[$x] = ['hl_id'=>(int)$row['ID'], 'name'=>$row['UF_NAME'], 'all'=>$all, 'other_n'=>count($other), 'other'=>array_slice($other, 0, 8), 'pages'=>$pages];
}
// нет ли уже значений/записей с новыми названиями (сравнение точное, в PHP — у MySQL регистр не важен)
$clash = [];
foreach (array_unique(array_column($D['items'], 'new')) as $n) {
  $re = CIBlockPropertyEnum::GetList([], ['PROPERTY_ID'=>$pe['ID']]);
  while ($e = $re->Fetch()) if (mb_strtolower($e['VALUE']) === mb_strtolower($n)) $clash[] = ['enum', (int)$e['ID'], $e['VALUE']];
  $rh = $hl::getList(['filter'=>['=UF_NAME'=>'Rush: '.$n]]);
  while ($h = $rh->fetch()) $clash[] = ['hl', (int)$h['ID'], $h['UF_NAME']];
}
echo json_encode(['cur'=>$cur, 'enums'=>$byEnum, 'xmls'=>$byXml, 'clash'=>$clash], JSON_UNESCAPED_UNICODE);
"""


def recon(items: list[dict]) -> dict:
    res = run(RECON_PHP, {"items": items})
    bad = [
        i["art"]
        for i in items
        if res["cur"][str(i["id"])][1] != i["old"]
        or res["cur"][str(i["id"])][2] != i["xml"]
    ]
    print("товаров к правке", len(items), "| не совпало с ожидаемым:", bad)
    print(
        json.dumps(
            {k: res[k] for k in ("enums", "xmls", "clash")},
            ensure_ascii=False,
            indent=1,
        )
    )
    return res


# Значение списка: rename — только у наших товаров, переименовать на месте;
# new — общее с плиткой (Laparet/LCM Borneo, Cube Ceramica Simple): своё значение для Rush + перепривязать нашу страницу;
# keep — общее с Roca/Azario VICTORIA: не трогать (в карточке видно справочник, он переименуется).
ENUM_MODE = {"Borneo": "new", "Simple": "new", "VICTORIA": "keep"}

APPLY_PHP = r"""
$dry = !empty($D['dry']);
$PID = (int) CIBlockProperty::GetList([], ['IBLOCK_ID'=>61, 'CODE'=>'PROP_1240'])->Fetch()['ID'];
$hl = \Bitrix\Highloadblock\HighloadBlockTable::compileEntity(11)->getDataClass();
$db = \Bitrix\Main\Application::getConnection();
$ibe = new CIBlockElement(); $en = new CIBlockPropertyEnum();
$log = []; $err = [];
foreach ($D['colls'] as $c) {
  $cid = array_map('intval', $c['ids']);
  $cur = [];
  foreach ($cid as $id) { $r = CIBlockElement::GetList([], ['IBLOCK_ID'=>61, 'ID'=>$id], false, false, ['ID','PROPERTY_PROP_1240'])->Fetch(); $cur[(int)$r['PROPERTY_PROP_1240_ENUM_ID']] = 1; }
  if (count($cur) !== 1) { $err[] = [$c['new'], 'у товаров разные значения', array_keys($cur)]; continue; }
  $eid = (int) key($cur); $old = CIBlockPropertyEnum::GetByID($eid);
  if ($old['VALUE'] !== $c['old'] && $old['VALUE'] !== $c['new']) { $err[] = [$c['new'], 'значение не то', $old['VALUE']]; continue; }
  $others = (int) $db->queryScalar("SELECT COUNT(*) FROM b_iblock_element_property WHERE IBLOCK_PROPERTY_ID=$PID AND VALUE_ENUM=$eid AND IBLOCK_ELEMENT_ID NOT IN (".implode(',', $cid).")");
  if ($c['mode'] === 'rename') {
    if ($others) { $err[] = [$c['new'], "значение $eid есть у $others чужих товаров"]; continue; }
    if ($old['VALUE'] !== $c['new']) { $log[] = ['enum_rename', $eid, $old['VALUE'], $c['new']]; if (!$dry) $en->Update($eid, ['VALUE'=>$c['new']]); }
  } elseif ($c['mode'] === 'new') {
    $newId = 0; $xmlBusy = false;
    $re = CIBlockPropertyEnum::GetList([], ['PROPERTY_ID'=>$PID]);
    while ($e = $re->Fetch()) { if ($e['VALUE'] === $c['new']) $newId = (int)$e['ID']; if ($e['XML_ID'] === $c['xml']) $xmlBusy = true; }
    if (!$newId) {
      if ($xmlBusy) { $err[] = [$c['new'], 'XML_ID занят', $c['xml']]; continue; }
      $log[] = ['enum_add', $c['new'], $c['xml'], 'было '.$eid.' '.$old['VALUE']];
      if (!$dry) { $newId = (int) $en->Add(['PROPERTY_ID'=>$PID, 'VALUE'=>$c['new'], 'XML_ID'=>$c['xml'], 'SORT'=>(int)$old['SORT'] ?: 500]); if (!$newId) { $err[] = [$c['new'], 'не создалось']; continue; } }
    }
    if ($newId !== $eid) {
      $log[] = ['products_enum', $eid, $newId, $cid];
      if (!$dry) foreach ($cid as $id) CIBlockElement::SetPropertyValuesEx($id, 61, ['PROP_1240'=>$newId]);
      $rp = CIBlockElement::GetList([], ['IBLOCK_ID'=>73, '=PROPERTY_COLLECTIONS_HL'=>$c['xml'], 'PROPERTY_collection_connect'=>$eid], false, false, ['ID','NAME']);
      while ($p = $rp->Fetch()) { $log[] = ['page_connect', (int)$p['ID'], $eid, $newId]; if (!$dry) CIBlockElement::SetPropertyValuesEx($p['ID'], 73, ['collection_connect'=>$newId]); }
    }
  }
  $row = $hl::getList(['filter'=>['=UF_XML_ID'=>$c['xml']]])->fetch();
  if (!$row) { $err[] = [$c['new'], 'нет записи HL', $c['xml']]; continue; }
  if ($row['UF_NAME'] !== 'Rush: '.$c['new']) {
    $log[] = ['hl_rename', (int)$row['ID'], $row['UF_NAME'], 'Rush: '.$c['new']];
    if (!$dry) { $r = $hl::update($row['ID'], ['UF_NAME'=>'Rush: '.$c['new']]); if (!$r->isSuccess()) $err[] = [$c['new'], implode('; ', $r->getErrorMessages())]; }
  }
  // страницу переименовываем, только если имя то, что ставил импорт (ручные правки не затираем)
  $rp = CIBlockElement::GetList([], ['IBLOCK_ID'=>73, '=PROPERTY_COLLECTIONS_HL'=>$c['xml']], false, false, ['ID','NAME']);
  while ($p = $rp->Fetch()) {
    if ($p['NAME'] === 'Коллекция Rush '.$c['old']) {
      $log[] = ['page_rename', (int)$p['ID'], $p['NAME'], 'Коллекция Rush '.$c['new']];
      if (!$dry && !$ibe->Update($p['ID'], ['NAME'=>'Коллекция Rush '.$c['new']])) $err[] = [$p['ID'], $ibe->LAST_ERROR];
      // title/description страницы из {=this.name} лежат готовыми в b_iblock_element_iprop — Update их не пересобрал
      if (!$dry) (new \Bitrix\Iblock\InheritedProperty\ElementValues(73, $p['ID']))->clearValues();
    }
    elseif ($p['NAME'] !== 'Коллекция Rush '.$c['new']) $log[] = ['page_skip', (int)$p['ID'], $p['NAME']];
  }
}
if (!$dry) {
  foreach ($D['all_ids'] as $id) \Bitrix\Iblock\PropertyIndex\Manager::updateElementIndex(61, (int)$id);
  CIBlock::clearIblockTagCache(61); CIBlock::clearIblockTagCache(73);
  \Bitrix\Main\Data\Cache::createInstance()->cleanDir('collection_cache_key_path');
}
echo json_encode(['dry'=>$dry, 'log'=>$log, 'err'=>$err], JSON_UNESCAPED_UNICODE);
"""


def apply(items: list[dict], dry: bool) -> None:
    colls: dict[str, dict] = {}
    for i in items:
        c = colls.setdefault(
            i["xml"],
            {
                "old": i["old"],
                "new": i["new"],
                "xml": i["xml"],
                "mode": ENUM_MODE.get(i["old"], "rename"),
                "ids": [],
            },
        )
        c["ids"].append(i["id"])
    res = run(
        APPLY_PHP,
        {
            "dry": dry,
            "colls": list(colls.values()),
            "all_ids": [i["id"] for i in items],
        },
    )
    for row in res["log"]:
        print(*row)
    print("ОШИБКИ:", res["err"] or "нет", "| сухой прогон" if dry else "")
    if not dry:
        state = load_state()
        state.setdefault("collections_renamed", []).append(
            {"log": res["log"], "err": res["err"]}
        )
        save_state(state)


def main() -> None:
    xlsx, stage = Path(sys.argv[1]), sys.argv[2]
    items = changes(load_products(xlsx))
    if stage == "recon":
        recon(items)
    elif stage in ("dry", "apply"):
        apply(items, dry=stage == "dry")


if __name__ == "__main__":
    main()
