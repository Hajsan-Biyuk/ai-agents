#!/usr/bin/env python3
"""
Avanti / AllerBath, лист «Мебель, унитазы» (Avanti-AllerBath.xls, 18.12): новые товары со строки 186 (+ A18945),
коллекция как в файле и цена — у всего листа. Только atriumceramic.ru.

Этапы (по порядку), каждый пишет в журнал отката STATE:
  dry              — сухой прогон AtriumImporter по новым, ничего не пишет
  content          — создать новые карточки (без фото и коллекции) и сразу выключить
  collections-dry  — план по коллекциям, без записи
  collections      — «Коллекция» (PROP_1240) + справочник HL 11 у всех товаров листа
  prices-dry       — какие цены поменяются
  prices           — базовая цена из файла
  fix              — единица измерения новых + недостающие поля фильтров (docx)
  photos           — фото с карточек опта (ссылки в файле устарели: 1С опта перезалил фото), пережатие
  check            — что у новых нет фото/цены/раздела/коллекции
  activate         — включить проверенные, «В наличии: Да» после последнего Update

  .venv/bin/python avanti/import_avanti.py <этап>
"""

from __future__ import annotations

import base64
import json
import os
import subprocess
import sys
import tempfile
from datetime import datetime
from pathlib import Path

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE))
sys.path.insert(0, str(HERE.parent / "rush"))
from avanti_data import BRAND_ID, is_new, product, rows
from import_rush import IMPORTER, PHOTO_PHP, run

STATE = HERE.parents[1] / "Atrium-roznica/data-fixes/2026-12-18_avanti-mebel.json"
RECON = HERE.parent / "data/reports/avanti_recon.json"
BRIDGE = HERE.parents[2] / "bitrix_bridge_cursor_compiled"
PREFIX = {"AVANTI": "Avanti", "AllerBath": "AllerBath"}
# новые для листа коллекции AllerBath, у которых уже есть запись справочника (душевые 27.10, без префикса бренда)
HL_HINT = {"Эссен / Essen": "essen", "Бонн / Bonn": "bonn"}
# docx: поля фильтра, которых нет в разделе; образец отображения — раздел, где поле уже в фильтре
FILTERS = [(477, "OSOBENNOSTI", 326), (334, "PROP_1377", 333)]


def load_state() -> dict:
    return json.loads(STATE.read_text(encoding="utf-8")) if STATE.exists() else {}


def save_state(state: dict) -> None:
    state["updated"] = datetime.now().isoformat(timespec="seconds")
    STATE.write_text(json.dumps(state, ensure_ascii=False, indent=1), encoding="utf-8")


def site_ids() -> dict[str, int]:
    """артикул файла (латиница) → ID на сайте: старые из разведки, новые из журнала."""
    found = {
        f["art"]: f["id"]
        for f in json.loads(RECON.read_text(encoding="utf-8"))["found"]
    }
    ids = {
        r["article"]: found[r["site_article"]]
        for r in rows()
        if r["site_article"] in found
    }
    ids.update(load_state().get("ids", {}))
    return ids


def new_products() -> list[dict]:
    return [product(r, []) for r in rows() if is_new(r)]


def stage_dry() -> None:
    ps = new_products()
    tot = {"created": 0, "updated": 0, "errors": []}
    for i in range(0, len(ps), 16):
        res = run(
            IMPORTER
            + "echo json_encode($imp->run($D['products']), JSON_UNESCAPED_UNICODE);",
            {"dry": True, "products": ps[i : i + 16]},
        )
        for k in ("created", "updated"):
            tot[k] += int(res.get(k) or 0)
        tot["errors"] += res.get("errors") or []
        print(
            f"dry {i + 1}-{i + 16}:",
            *(res.get("log") or [])[:3],
            sep="\n  ",
            flush=True,
        )
    print("DRY", tot)


def stage_content() -> None:
    state = load_state()
    ids = state.setdefault("ids", {})
    todo = [p for p in new_products() if p["article"] not in ids]
    for i in range(0, len(todo), 8):
        chunk = todo[i : i + 8]
        res = run(
            r"""
$enumMax = (int) \Bitrix\Main\Application::getConnection()->queryScalar(
  "SELECT MAX(e.ID) FROM b_iblock_property_enum e JOIN b_iblock_property p ON p.ID=e.PROPERTY_ID WHERE p.IBLOCK_ID=61");
"""
            + IMPORTER
            + r"""
$rep = $imp->run($D['products']);
$ids = []; $el = new CIBlockElement();
foreach ($D['products'] as $p) {
  $r = CIBlockElement::GetList([], ['IBLOCK_ID'=>61, '=PROPERTY_CML2_ARTICLE'=>$p['article']], false, false, ['ID'])->Fetch();
  if ($r) { $ids[$p['article']] = (int)$r['ID']; $el->Update($r['ID'], ['ACTIVE'=>'N']); }
}
$rs = \Bitrix\Main\Application::getConnection()->query("SELECT e.ID, p.CODE, e.VALUE FROM b_iblock_property_enum e JOIN b_iblock_property p ON p.ID=e.PROPERTY_ID WHERE p.IBLOCK_ID=61 AND e.ID > ".$enumMax);
$enums = []; while ($r = $rs->fetch()) $enums[] = [(int)$r['ID'], $r['CODE'], $r['VALUE']];
unset($rep['log']);
echo json_encode(['rep'=>$rep, 'ids'=>$ids, 'enums'=>$enums], JSON_UNESCAPED_UNICODE);
""",
            {"products": chunk},
        )
        ids.update(res["ids"])
        state.setdefault("enums_created", []).extend(res["enums"])
        save_state(state)
        print(
            f"content {i + 1}-{i + len(chunk)}: created={res['rep'].get('created')} errors={res['rep'].get('errors')} ids={len(res['ids'])} new_enums={res['enums']}",
            flush=True,
        )
        if res["rep"].get("errors") or len(res["ids"]) != len(chunk):
            raise SystemExit("ошибки импортёра — стоп")
    print("новых карточек", len(ids))


COLLECTIONS_PHP = r"""
$dry = !empty($D['dry']);
$PID = (int) CIBlockProperty::GetList([], ['IBLOCK_ID'=>61, 'CODE'=>'PROP_1240'])->Fetch()['ID'];
$hl = \Bitrix\Highloadblock\HighloadBlockTable::compileEntity(11)->getDataClass();
$db = \Bitrix\Main\Application::getConnection();
$en = new CIBlockPropertyEnum();
$sheet = array_map('intval', $D['sheet_ids']);
$brandOf = function ($id) { $r = CIBlockElement::GetList([], ['IBLOCK_ID'=>61, 'ID'=>$id], false, false, ['ID','PROPERTY_BRAND'])->Fetch(); return (int)$r['PROPERTY_BRAND_VALUE']; };
// сравнение названий точное, в PHP: у MySQL регистр не важен
$enumMap = []; $xmlSet = [];
$re = CIBlockPropertyEnum::GetList([], ['PROPERTY_ID'=>$PID]);
while ($e = $re->Fetch()) { if (!isset($enumMap[$e['VALUE']])) $enumMap[$e['VALUE']] = (int)$e['ID']; $xmlSet[$e['XML_ID']] = 1; }
$log = []; $err = []; $pages = [];
foreach ($D['groups'] as $g) {
  $ids = array_map('intval', $g['ids']); $B = (int)$g['brand']; $sameNew = array_map('intval', $g['same_new_ids']);
  $cur = []; $curX = [];
  foreach ($ids as $id) {
    $r = CIBlockElement::GetList([], ['IBLOCK_ID'=>61, 'ID'=>$id], false, false, ['ID','PROPERTY_PROP_1240','PROPERTY_COLLECTION_HL'])->Fetch();
    $cur[$id] = (int)$r['PROPERTY_PROP_1240_ENUM_ID']; $curX[$id] = (string)$r['PROPERTY_COLLECTION_HL_VALUE'];
  }
  $E = array_values(array_unique(array_filter($cur))); $X = array_values(array_unique(array_filter($curX)));
  if (count($E) > 1 || count($X) > 1) { $err[] = [$g['new'], 'у товаров разные значения', $E, $X]; continue; }
  // --- список «Коллекция»: своё значение переименовать, общее с чужими брендами/страницами не трогать
  $target = 0; $ourPages = [];
  if ($E) {
    $eid = $E[0]; $old = CIBlockPropertyEnum::GetByID($eid); $shared = [];
    $rs = $db->query("SELECT IBLOCK_ELEMENT_ID id FROM b_iblock_element_property WHERE IBLOCK_PROPERTY_ID=$PID AND VALUE_ENUM=$eid");
    while ($r = $rs->fetch()) { $id = (int)$r['id'];
      if (in_array($id, $ids) || in_array($id, $sameNew)) continue;
      if (in_array($id, $sheet) || $brandOf($id) !== $B) $shared[] = $id; }
    $rp = CIBlockElement::GetList([], ['IBLOCK_ID'=>73, 'PROPERTY_collection_connect'=>$eid], false, false, ['ID','NAME','PROPERTY_FABRIC']);
    while ($p = $rp->Fetch()) { $pages[(int)$p['ID']] = $p['NAME'];
      if ((int)$p['PROPERTY_FABRIC_VALUE'] === $B) $ourPages[] = (int)$p['ID']; else $shared[] = 'стр.'.$p['ID']; }
    if (!$shared) {
      $target = $eid;
      if ($old['VALUE'] !== $g['new']) {
        if (isset($enumMap[$g['new']]) && $enumMap[$g['new']] !== $eid) { $err[] = [$g['new'], 'такое значение уже есть', $enumMap[$g['new']]]; continue; }
        $log[] = ['enum_rename', $eid, $old['VALUE'], $g['new']];
        if (!$dry && !$en->Update($eid, ['VALUE'=>$g['new']])) { $err[] = [$g['new'], 'не переименовалось', $eid]; continue; }
        unset($enumMap[$old['VALUE']]); $enumMap[$g['new']] = $eid;
      }
    }
  }
  if (!$target) {
    if (isset($enumMap[$g['new']])) $target = $enumMap[$g['new']];
    else {
      $xml = CUtil::translit($g['new'], 'ru', ['replace_space'=>'-', 'replace_other'=>'-']);
      if (isset($xmlSet[$xml])) { $err[] = [$g['new'], 'XML_ID занят', $xml]; continue; }
      $log[] = ['enum_add', $g['new'], $xml, $E ? 'вместо общего '.$E[0] : 'новая коллекция'];
      if ($dry) $target = -1;
      elseif (!($target = (int)$en->Add(['PROPERTY_ID'=>$PID, 'VALUE'=>$g['new'], 'XML_ID'=>$xml, 'SORT'=>500]))) { $err[] = [$g['new'], 'не создалось']; continue; }
      $enumMap[$g['new']] = $target; $xmlSet[$xml] = 1;
    }
    if ($ourPages) $err[] = [$g['new'], 'страница бренда привязана к общему значению — перепривязать руками', $ourPages];
  }
  $set = array_keys(array_filter($cur, function ($e) use ($target) { return $e !== $target; }));
  if ($set) { $log[] = ['products_enum', $target, $E[0] ?? 0, $set]; if (!$dry) foreach ($set as $id) CIBlockElement::SetPropertyValuesEx($id, 61, ['PROP_1240'=>$target]); }
  // --- справочник «Коллекции» (HL 11): карточка и фильтр
  $tname = $g['prefix'].': '.$g['new'];
  $x = $X[0] ?? (string)($g['hl_hint'] ?? '');
  if ($x !== '') {
    $row = $hl::getList(['filter'=>['=UF_XML_ID'=>$x]])->fetch();
    if (!$row) { $err[] = [$g['new'], 'нет записи HL', $x]; continue; }
    $foreign = [];
    $rs = CIBlockElement::GetList([], ['IBLOCK_ID'=>61, '=PROPERTY_COLLECTION_HL'=>$x], false, false, ['ID','PROPERTY_BRAND']);
    while ($r = $rs->Fetch()) if ((int)$r['PROPERTY_BRAND_VALUE'] !== $B) $foreign[] = (int)$r['ID'];
    if ($foreign) { $err[] = [$g['new'], "запись HL $x есть у чужих брендов", $foreign]; continue; }
    if ($row['UF_NAME'] !== $tname) {
      $log[] = ['hl_rename', (int)$row['ID'], $row['UF_NAME'], $tname];
      if (!$dry) { $r = $hl::update($row['ID'], ['UF_NAME'=>$tname]); if (!$r->isSuccess()) { $err[] = [$g['new'], implode('; ', $r->getErrorMessages())]; continue; } }
    }
  } else {
    $latin = trim(preg_replace('~^.*/~', '', $g['new']));
    $x = mb_strtolower(CUtil::translit($latin, 'ru', ['replace_space'=>'-', 'replace_other'=>'-'])).'_'.mb_strtolower($g['prefix']);
    $row = $hl::getList(['filter'=>['=UF_XML_ID'=>$x]])->fetch() ?: $hl::getList(['filter'=>['=UF_NAME'=>$tname]])->fetch();
    if ($row) {
      if ($row['UF_NAME'] !== $tname) { $err[] = [$g['new'], 'XML занят другой записью HL', $row['UF_XML_ID'], $row['UF_NAME']]; continue; }
      $x = $row['UF_XML_ID'];
    } else {
      $log[] = ['hl_add', $tname, $x];
      if (!$dry) { $r = $hl::add(['UF_NAME'=>$tname, 'UF_XML_ID'=>$x, 'UF_SORT'=>500, 'UF_DEF'=>0]); if (!$r->isSuccess()) { $err[] = [$g['new'], implode('; ', $r->getErrorMessages())]; continue; } }
    }
  }
  $setX = array_keys(array_filter($curX, function ($v) use ($x) { return $v !== $x; }));
  if ($setX) { $log[] = ['products_hl', $x, $X[0] ?? '', $setX]; if (!$dry) foreach ($setX as $id) CIBlockElement::SetPropertyValuesEx($id, 61, ['COLLECTION_HL'=>$x]); }
}
if (!$dry) {
  foreach ($sheet as $id) \Bitrix\Iblock\PropertyIndex\Manager::updateElementIndex(61, $id);
  CIBlock::clearIblockTagCache(61); CIBlock::clearIblockTagCache(73);
  \Bitrix\Main\Data\Cache::createInstance()->cleanDir('collection_cache_key_path');
}
echo json_encode(['dry'=>$dry, 'log'=>$log, 'err'=>$err, 'pages'=>$pages], JSON_UNESCAPED_UNICODE);
"""


def stage_collections(dry: bool) -> None:
    ids = site_ids()
    groups: dict[tuple, dict] = {}
    for r in rows():
        if r["article"] not in ids or not r["collection"]:
            continue  # A15368/A15369 — коллекции нет ни в файле, ни на сайте
        g = groups.setdefault(
            (r["brand"], r["collection"]),
            {
                "brand": BRAND_ID[r["brand"]],
                "prefix": PREFIX[r["brand"]],
                "new": r["collection"],
                "hl_hint": HL_HINT.get(r["collection"])
                if r["brand"] == "AllerBath"
                else None,
                "ids": [],
            },
        )
        g["ids"].append(ids[r["article"]])
    for g in groups.values():
        g["same_new_ids"] = [
            i for h in groups.values() if h["new"] == g["new"] for i in h["ids"]
        ]
    res = run(
        COLLECTIONS_PHP,
        {
            "dry": dry,
            "groups": list(groups.values()),
            "sheet_ids": sorted(set(ids.values())),
        },
    )
    for row in res["log"]:
        print(*row)
    print("страницы ИБ 73 у значений (названия не трогаем):", res["pages"])
    print("ОШИБКИ:", res["err"] or "нет", "| сухой прогон" if dry else "")
    if not dry:
        state = load_state()
        state.setdefault("collections", []).append(
            {"log": res["log"], "err": res["err"]}
        )
        save_state(state)


PRICES_PHP = r"""
$dry = !empty($D['dry']); $log = []; $err = [];
foreach ($D['items'] as $it) {
  $p = CPrice::GetList([], ['PRODUCT_ID'=>$it['id'], 'CATALOG_GROUP_ID'=>1])->Fetch();
  if (!$p) { $err[] = [$it['art'], 'нет базовой цены']; continue; }
  if (abs((float)$p['PRICE'] - $it['price']) < 0.005) continue;
  $log[] = [$it['id'], $it['art'], (float)$p['PRICE'], $it['price']];
  if ($dry) continue;
  if (!CPrice::Update($p['ID'], ['PRODUCT_ID'=>$it['id'], 'CATALOG_GROUP_ID'=>1, 'PRICE'=>$it['price'], 'CURRENCY'=>$p['CURRENCY']])) { $err[] = [$it['art'], 'не обновилась']; continue; }
  // сортировка по цене в Аспро — по этим свойствам
  CIBlockElement::SetPropertyValuesEx($it['id'], 61, ['MINIMUM_PRICE'=>$it['price'], 'MAXIMUM_PRICE'=>$it['price']]);
  \Bitrix\Iblock\PropertyIndex\Manager::updateElementIndex(61, $it['id']);
}
if (!$dry && $log) CIBlock::clearIblockTagCache(61);
echo json_encode(['log'=>$log, 'err'=>$err], JSON_UNESCAPED_UNICODE);
"""


def stage_prices(dry: bool) -> None:
    ids = site_ids()
    new = {r["article"] for r in rows() if is_new(r)}
    items = [
        {"id": ids[r["article"]], "art": r["site_article"], "price": r["price"]}
        for r in rows()
        if r["article"] in ids and r["article"] not in new and r["price"] is not None
    ]
    res = run(PRICES_PHP, {"dry": dry, "items": items})
    for row in res["log"]:
        print(*row)
    print(
        f"проверено {len(items)}, меняется {len(res['log'])}, ошибки: {res['err'] or 'нет'}",
        "| сухой прогон" if dry else "",
    )
    if not dry:
        state = load_state()
        state.setdefault("prices", []).append(res)
        save_state(state)


def stage_fix() -> None:
    state = load_state()
    ref = next(iter(json.loads(RECON.read_text(encoding="utf-8"))["found"]))["id"]
    res = run(
        r"""
$m = (int) CCatalogProduct::GetByID($D['ref'])['MEASURE'];
$measure = [];
foreach ($D['ids'] as $id) { $p = CCatalogProduct::GetByID($id); if ((int)$p['MEASURE'] !== $m) { $measure[] = [$id, (int)$p['MEASURE']]; CCatalogProduct::Update($id, ['MEASURE'=>$m]); } }
$filters = [];
foreach ($D['filters'] as [$sid, $code, $refSid]) {
  $p = CIBlockProperty::GetList([], ['IBLOCK_ID'=>61, 'CODE'=>$code])->Fetch();
  $links = CIBlockSectionPropertyLink::GetArray(61, $sid);
  if (isset($links[$p['ID']]) && $links[$p['ID']]['SMART_FILTER'] === 'Y') continue;
  $ref = CIBlockSectionPropertyLink::GetArray(61, $refSid)[$p['ID']] ?? [];
  $link = ['SMART_FILTER'=>'Y', 'IBLOCK_ID'=>61];
  foreach (['DISPLAY_TYPE','DISPLAY_EXPANDED','FILTER_HINT'] as $k) if (isset($ref[$k])) $link[$k] = $ref[$k];
  CIBlockSectionPropertyLink::Set($sid, $p['ID'], $link);
  $filters[] = [$sid, $code, (int)$p['ID'], $p['NAME'], $links[$p['ID']] ?? null, $link];
}
CBitrixComponent::clearComponentCache('bitrix:catalog.smart.filter');
echo json_encode(['measure_ref'=>$m, 'measure_fixed'=>$measure, 'filters'=>$filters, 'index'=>CIBlock::GetArrayByID(61)['PROPERTY_INDEX']], JSON_UNESCAPED_UNICODE);
""",
        {"ref": ref, "ids": list(state["ids"].values()), "filters": FILTERS},
    )
    state["fix"] = res
    save_state(state)
    print(json.dumps(res, ensure_ascii=False, indent=1))


OPT_PHOTOS_PHP = r"""<?php
CModule::IncludeModule('iblock');
$D = json_decode(base64_decode('__D__'), true);
$out = [];
$rs = CIBlockElement::GetList([], ['IBLOCK_ID'=>80, '=PROPERTY_CML2_ARTICLE'=>$D], false, false, ['ID','DETAIL_PICTURE','PROPERTY_CML2_ARTICLE']);
while ($r = $rs->Fetch()) {
  $ph = []; if ($r['DETAIL_PICTURE']) $ph[] = CFile::GetPath($r['DETAIL_PICTURE']);
  $rp = CIBlockElement::GetProperty(80, $r['ID'], ['sort'=>'asc'], ['CODE'=>'MORE_PHOTO']);
  while ($p = $rp->Fetch()) if ($p['VALUE']) $ph[] = CFile::GetPath($p['VALUE']);
  $out[$r['PROPERTY_CML2_ARTICLE_VALUE']][] = $ph;
}
echo json_encode($out, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
"""


def opt_photos(arts: list[str]) -> dict[str, list[str]]:
    """Текущие фото карточек опта (ИБ 80) по артикулу — абсолютные ссылки."""
    code = OPT_PHOTOS_PHP.replace(
        "__D__", base64.b64encode(json.dumps(arts).encode()).decode()
    )
    with tempfile.NamedTemporaryFile(
        "w", suffix=".php", delete=False, encoding="utf-8"
    ) as f:
        f.write(code)
    try:
        out = subprocess.run(
            [
                sys.executable,
                "tools/run_php_once.py",
                ".env.atriumceramic-opt",
                "aspro_max_opt_site",
                f.name,
            ],
            cwd=BRIDGE,
            capture_output=True,
            text=True,
            timeout=600,
            check=False,
        ).stdout
    finally:
        os.unlink(f.name)
    res = json.loads(out[out.find("{") : out.rfind("}") + 1])
    return {
        a: ["https://opt.atriumceramic.ru" + p for p in v[0]]
        for a, v in res.items()
        if len(v) == 1
    }


def stage_photos() -> None:
    state = load_state()
    done = state.setdefault("photos", {})
    src = {r["article"]: r["src_article"] for r in rows() if is_new(r)}
    todo = [a for a in state["ids"] if a not in done]
    for i in range(0, len(todo), 6):
        chunk = todo[i : i + 6]
        # ссылки берём прямо перед загрузкой: обмен с 1С меняет пути
        opt = opt_photos(sorted({src[a] for a in chunk} | set(chunk)))
        items = []
        for a in chunk:
            photos = opt.get(a) or opt.get(src[a]) or []
            if not photos:
                print("нет фото на опте:", a)
            items.append({"id": state["ids"][a], "art": a, "photos": photos})
        res = run(PHOTO_PHP, {"items": items})
        for it in items:
            done[it["art"]] = res[str(it["id"])] | {"src": it["photos"]}
        save_state(state)
        print(
            f"photos {i + 1}-{i + len(chunk)}:",
            {it["art"]: res[str(it["id"])]["n"] for it in items},
            flush=True,
        )
    print("без фото:", [a for a, r in done.items() if not r["n"]])


CHECK_PHP = r"""
$out = [];
foreach ($D['ids'] as $art => $id) {
  $el = CIBlockElement::GetList([], ['ID'=>$id], false, false, ['ID','ACTIVE','NAME','IBLOCK_SECTION_ID','DETAIL_PICTURE','DETAIL_PAGE_URL','PROPERTY_COLLECTION_HL','PROPERTY_PROP_1240','PROPERTY_IN_STOCK','PROPERTY_BRAND'])->GetNext();
  $price = CPrice::GetBasePrice($id); $prod = CCatalogProduct::GetByID($id);
  $out[$art] = ['id'=>(int)$id, 'active'=>$el['ACTIVE'], 'sec'=>(int)$el['IBLOCK_SECTION_ID'], 'pic'=>(int)$el['DETAIL_PICTURE'],
    'price'=>(float)$price['PRICE'], 'qty'=>(int)$prod['QUANTITY'], 'coll'=>$el['PROPERTY_COLLECTION_HL_VALUE'], 'enum'=>$el['~PROPERTY_PROP_1240_VALUE'],
    'stock'=>$el['PROPERTY_IN_STOCK_VALUE'], 'brand'=>(int)$el['PROPERTY_BRAND_VALUE'], 'url'=>$el['DETAIL_PAGE_URL']];
}
echo json_encode($out, JSON_UNESCAPED_UNICODE);
"""

SECTION_ID = {
    "zerkala-vann": 327,
    "zerkalnye-shkafy": 328,
    "tumby-s-rakovinoy": 326,
    "penaly-i-shkafy": 477,
    "napolnye": 333,
    "podvesnye": 334,
}


def stage_check(activate: bool = False) -> None:
    state = load_state()
    res = run(CHECK_PHP, {"ids": state["ids"]})
    by_art = {p["article"]: p for p in new_products()}
    coll = {r["article"]: r["collection"] for r in rows()}
    bad = {}
    for art, r in res.items():
        p = by_art[art]
        problems = [
            k
            for k, ok in [
                ("pic", r["pic"] > 0),
                ("price", abs(r["price"] - p["price_retail"]) < 0.01),
                ("qty", r["qty"] == 500),
                ("stock", r["stock"] == "Да"),
                ("brand", r["brand"] == BRAND_ID[p["brand"]]),
                ("coll", r["enum"] == coll[art] and bool(r["coll"])),
                ("sec", r["sec"] == SECTION_ID[p["sections"][0][-1]]),
            ]
            if not ok
        ]
        if problems:
            bad[art] = problems
    print("проверено", len(res), "с проблемами", len(bad), bad)
    if activate:
        # Аспро (CMaxEvents::DoIBlockAfterSave) на каждом Update ставит IN_STOCK «Нет» — «Да» пишем после включения
        good = [r["id"] for art, r in res.items() if set(bad.get(art, [])) <= {"stock"}]
        out = run(
            r"""
$el = new CIBlockElement(); $n = 0;
$yes = CIBlockPropertyEnum::GetList([], ['IBLOCK_ID'=>61, 'CODE'=>'IN_STOCK', 'XML_ID'=>'Y'])->Fetch();
foreach ($D['ids'] as $id) {
  if ($el->Update($id, ['ACTIVE'=>'Y'])) $n++;
  CIBlockElement::SetPropertyValuesEx($id, 61, ['IN_STOCK'=>$yes['ID']]);
  \Bitrix\Iblock\PropertyIndex\Manager::updateElementIndex(61, $id);
}
CIBlock::clearIblockTagCache(61);
echo json_encode(['activated'=>$n, 'in_stock'=>(int)$yes['ID']]);
""",
            {"ids": good},
        )
        state["activated"] = good
        print(out)
    state["check"] = {"bad": bad, "urls": {a: r["url"] for a, r in res.items()}}
    save_state(state)


def main() -> None:
    stage = sys.argv[1]
    {
        "dry": stage_dry,
        "content": stage_content,
        "collections-dry": lambda: stage_collections(True),
        "collections": lambda: stage_collections(False),
        "prices-dry": lambda: stage_prices(True),
        "prices": lambda: stage_prices(False),
        "fix": stage_fix,
        "photos": stage_photos,
        "check": stage_check,
        "activate": lambda: stage_check(activate=True),
    }[stage]()


if __name__ == "__main__":
    main()
