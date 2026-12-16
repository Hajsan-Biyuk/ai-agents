#!/usr/bin/env python3
"""
Rush: новые товары из «Rush (1).xlsx», лист «Арматура», строки с 54-й (164 шт.).

Этапы (по порядку), каждый пишет в журнал отката STATE:
  dry       — сухой прогон AtriumImporter на бою, ничего не пишет
  content   — создать карточки (без фото) и сразу выключить их в том же запуске
  fix       — «В наличии», фильтр «Коллекции» (HL 11 «Rush: X»), цвет из двух значений, фасет-индекс
  photos    — фото: больше 1 МБ или 2000 px → JPEG до 2000 px на белом фоне
  pages     — страницы «Коллекция Rush X» (ИБ 73) для новых значений коллекции
  check     — что у карточек нет фото/цены/раздела/коллекции
  activate  — включить проверенные карточки + фасет-индекс

  .venv/bin/python rush/import_rush.py <xlsx> <этап>
"""

from __future__ import annotations

import base64
import json
import sys
from datetime import datetime
from pathlib import Path

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE))
sys.path.insert(0, str(HERE.parents[1] / "Atrium-roznica/tools"))
from bridge import php
from rush_data import load_products

STATE = HERE.parents[1] / "Atrium-roznica/data-fixes/2026-12-16_rush-new-products.json"
HEAD = r"""
CModule::IncludeModule('iblock'); CModule::IncludeModule('catalog'); CModule::IncludeModule('highloadblock');
@set_time_limit(0);
$DR = $_SERVER['DOCUMENT_ROOT'];
"""


def run(code: str, data) -> dict:
    b64 = base64.b64encode(json.dumps(data, ensure_ascii=False).encode()).decode()
    out = php(HEAD + "$D = json_decode(base64_decode('" + b64 + "'), true);\n" + code)
    start = out.find("{")
    if start < 0:
        raise RuntimeError("нет JSON в ответе: " + out[-1500:])
    return json.loads(out[start:])


def load_state() -> dict:
    return json.loads(STATE.read_text(encoding="utf-8")) if STATE.exists() else {}


def save_state(state: dict) -> None:
    state["updated"] = datetime.now().isoformat(timespec="seconds")
    STATE.write_text(json.dumps(state, ensure_ascii=False, indent=1), encoding="utf-8")


IMPORTER = r"""
require_once $DR.'/local/php_interface/atrium_import/AtriumImporter.php';
$config = require $DR.'/local/tools/import/config.php';
$imp = new AtriumImporter($config);
$imp->setDryRun(!empty($D['dry']));
$imp->setWithPhotos(false);
$imp->setUpdateMode('prices_only');
"""

ENUM_MAX = r"""
$enumMax = (int) \Bitrix\Main\Application::getConnection()->queryScalar(
  "SELECT MAX(e.ID) FROM b_iblock_property_enum e JOIN b_iblock_property p ON p.ID=e.PROPERTY_ID WHERE p.IBLOCK_ID=61");
"""


def stage_dry(products: list[dict]) -> None:
    tot = {"created": 0, "updated": 0, "errors": []}
    for i in range(0, len(products), 40):
        res = run(
            IMPORTER
            + "echo json_encode($imp->run($D['products']), JSON_UNESCAPED_UNICODE);",
            {"dry": True, "products": products[i : i + 40]},
        )
        for k in ("created", "updated"):
            tot[k] += int(res.get(k) or 0)
        tot["errors"] += res.get("errors") or []
        print(
            f"dry {i + 1}-{i + 40}: +{res.get('created')} ~{res.get('updated')} err={len(res.get('errors') or [])}",
            *(res.get("log") or [])[:2],
            sep="\n  ",
            flush=True,
        )
    print("DRY", tot)


def stage_content(products: list[dict]) -> None:
    state = load_state()
    ids = state.setdefault("ids", {})
    todo = [p for p in products if p["article"] not in ids]
    for i in range(0, len(todo), 20):
        chunk = todo[i : i + 20]
        res = run(
            ENUM_MAX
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
        if res["rep"].get("unknown_attributes") or res["rep"].get("unknownAttributes"):
            state.setdefault("unknown", []).append(res["rep"])
        save_state(state)
        print(
            f"content {i + 1}-{i + len(chunk)}: created={res['rep'].get('created')} errors={res['rep'].get('errors')} ids={len(res['ids'])} new_enums={res['enums']}",
            flush=True,
        )
        if res["rep"].get("errors"):
            raise SystemExit("ошибки импортёра — стоп")
    print("всего карточек", len(ids))


def stage_fix(products: list[dict]) -> None:
    state = load_state()
    ids = state["ids"]
    data = [
        {
            "id": ids[p["article"]],
            "coll": p["collection_name"],
            "color": p["attributes"].get("Цвет", ""),
        }
        for p in products
    ]
    res = run(
        r"""
$hl = \Bitrix\Highloadblock\HighloadBlockTable::compileEntity(11)->getDataClass();
$inStock = CIBlockPropertyEnum::GetList([], ['IBLOCK_ID'=>61, 'CODE'=>'IN_STOCK', 'XML_ID'=>'Y'])->Fetch();
if (!$inStock) { echo json_encode(['error'=>'нет IN_STOCK=Y']); return; }
$xmlByColl = []; $hlCreated = [];
foreach ($D['items'] as $it) {
  $c = trim($it['coll']); if ($c === '' || isset($xmlByColl[$c])) continue;
  $xml = mb_strtolower(CUtil::translit($c, 'ru', ['replace_space'=>'-', 'replace_other'=>'-'])) . '_rush';
  $row = $hl::getList(['filter'=>['=UF_XML_ID'=>$xml]])->fetch() ?: $hl::getList(['filter'=>['=UF_NAME'=>'Rush: '.$c]])->fetch();
  if (!$row) {
    $r = $hl::add(['UF_NAME'=>'Rush: '.$c, 'UF_XML_ID'=>$xml, 'UF_SORT'=>500, 'UF_DEF'=>0]);
    if (!$r->isSuccess()) { echo json_encode(['error'=>implode('; ', $r->getErrorMessages())]); return; }
    $hlCreated[] = [$r->getId(), 'Rush: '.$c, $xml];
    $row = ['UF_XML_ID'=>$xml];
  }
  $xmlByColl[$c] = $row['UF_XML_ID'];
}
$colorCls = null;
$cp = CIBlockProperty::GetList([], ['IBLOCK_ID'=>61,'CODE'=>'COLOR_REF2'])->Fetch(); $s = $cp['USER_TYPE_SETTINGS']; if (is_string($s)) $s = unserialize($s, ['allowed_classes'=>false]);
$colorCls = \Bitrix\Highloadblock\HighloadBlockTable::compileEntity(\Bitrix\Highloadblock\HighloadBlockTable::getList(['filter'=>['=TABLE_NAME'=>$s['TABLE_NAME']]])->fetch())->getDataClass();
$colorFix = [];
foreach ($D['items'] as $it) {
  $props = ['IN_STOCK' => $inStock['ID']];
  if ($it['coll'] !== '') $props['COLLECTION_HL'] = $xmlByColl[$it['coll']];
  // «Хром;Серый» нет в справочнике одной записью — ставим два цвета
  if (strpos($it['color'], ';') !== false && !$colorCls::getList(['filter'=>['=UF_NAME'=>$it['color']]])->fetch()) {
    $xs = [];
    foreach (explode(';', $it['color']) as $part) { $r = $colorCls::getList(['filter'=>['=UF_NAME'=>trim($part)]])->fetch(); if ($r) $xs[] = $r['UF_XML_ID']; }
    if ($xs) { $props['COLOR_REF2'] = $xs; $colorFix[$it['id']] = $xs; }
  }
  CIBlockElement::SetPropertyValuesEx($it['id'], 61, $props);
  $prod = CCatalogProduct::GetByID($it['id']);
  if (empty($prod['MEASURE'])) CCatalogProduct::Update($it['id'], ['MEASURE'=>5]);
  \Bitrix\Iblock\PropertyIndex\Manager::updateElementIndex(61, $it['id']);
}
echo json_encode(['hl_created'=>$hlCreated, 'xml'=>$xmlByColl, 'color_fix'=>$colorFix], JSON_UNESCAPED_UNICODE);
""",
        {"items": data},
    )
    if res.get("error"):
        raise SystemExit(res["error"])
    state.setdefault("hl_created", []).extend(res["hl_created"])
    state["collection_xml"] = res["xml"]
    save_state(state)
    print(json.dumps(res, ensure_ascii=False, indent=1))


PHOTO_PHP = r"""
function rush_file($url) {
  $f = CFile::MakeFileArray($url);
  if (!is_array($f) || empty($f['tmp_name']) || !is_file($f['tmp_name']) || filesize($f['tmp_name']) < 1000) return [null, 'нет файла'];
  $info = @getimagesize($f['tmp_name']);
  if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) return [null, 'не картинка'];
  [$w, $h] = $info; $size = filesize($f['tmp_name']);
  if ($size <= 1048576 && max($w, $h) <= 2000) return [$f, "$w x $h ".round($size/1024).'KB'];
  $src = @imagecreatefromstring(file_get_contents($f['tmp_name']));
  if (!$src) return [$f, 'GD не открыл, оригинал'];
  $k = min(1, 2000 / max($w, $h)); $nw = (int) round($w * $k); $nh = (int) round($h * $k);
  $dst = imagecreatetruecolor($nw, $nh);
  imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
  imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
  $name = preg_replace('/\.[a-z]+$/i', '', basename(parse_url($url, PHP_URL_PATH))) . '.jpg';
  $tmp = CTempFile::GetDirectoryName(1) . $name; CheckDirPath($tmp);
  imagejpeg($dst, $tmp, 86); imagedestroy($src); imagedestroy($dst);
  $out = CFile::MakeFileArray($tmp); $out['name'] = $name;
  return [$out, "$w x $h ".round($size/1024)."KB → $nw x $nh ".round(filesize($tmp)/1024).'KB'];
}
$res = []; $el = new CIBlockElement();
foreach ($D['items'] as $it) {
  $files = []; $log = [];
  foreach ($it['photos'] as $url) { [$f, $note] = rush_file($url); $log[] = $note; if ($f) $files[] = $f; if (count($files) >= 12) break; }
  if ($files) {
    $el->Update($it['id'], ['PREVIEW_PICTURE'=>$files[0], 'DETAIL_PICTURE'=>$files[0]]);
    $more = []; foreach (array_slice($files, 1) as $f) $more[] = ['VALUE'=>$f, 'DESCRIPTION'=>''];
    CIBlockElement::SetPropertyValuesEx($it['id'], 61, ['MORE_PHOTO' => $more ?: false,
      'ATRIUM_PHOTO_URLS' => json_encode($it['photos'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
  }
  $res[$it['id']] = ['n'=>count($files), 'log'=>$log];
}
echo json_encode($res, JSON_UNESCAPED_UNICODE);
"""


def stage_photos(products: list[dict]) -> None:
    state = load_state()
    done = state.setdefault("photos", {})
    todo = [
        {"id": state["ids"][p["article"]], "art": p["article"], "photos": p["photos"]}
        for p in products
        if p["article"] not in done
    ]
    for i in range(0, len(todo), 6):
        chunk = todo[i : i + 6]
        res = run(PHOTO_PHP, {"items": chunk})
        for it in chunk:
            done[it["art"]] = res[str(it["id"])]
        save_state(state)
        print(
            f"photos {i + 1}-{i + len(chunk)}:",
            {it["art"]: res[str(it["id"])]["n"] for it in chunk},
            flush=True,
        )
    print("без фото:", [a for a, r in done.items() if not r["n"]])


def stage_pages(products: list[dict]) -> None:
    state = load_state()
    names = sorted({p["collection_name"] for p in products if p["collection_name"]})
    res = run(
        r"""
$pe = CIBlockProperty::GetList([], ['IBLOCK_ID'=>61,'CODE'=>'PROP_1240'])->Fetch();
$created = []; $skipped = [];
foreach ($D['names'] as $n) {
  $e = CIBlockPropertyEnum::GetList([], ['PROPERTY_ID'=>$pe['ID'], 'VALUE'=>$n])->Fetch();
  if (!$e) { $skipped[] = [$n, 'нет значения PROP_1240']; continue; }
  $pg = CIBlockElement::GetList([], ['IBLOCK_ID'=>73, 'PROPERTY_collection_connect'=>$e['ID']], false, ['nTopCount'=>1], ['ID','NAME'])->Fetch();
  if ($pg) { $skipped[] = [$n, $pg['ID'].' '.$pg['NAME']]; continue; }
  $el = new CIBlockElement();
  $id = $el->Add(['IBLOCK_ID'=>73, 'IBLOCK_SECTION_ID'=>299, 'ACTIVE'=>'Y', 'NAME'=>'Коллекция Rush '.$n,
    'CODE'=>'kollektsiya-rush-'.CUtil::translit($n, 'ru', ['replace_space'=>'-','replace_other'=>'-']),
    'PROPERTY_VALUES'=>['FABRIC'=>41765, 'collection_connect'=>$e['ID']]]);
  if (!$id) { $skipped[] = [$n, 'ошибка: '.$el->LAST_ERROR]; continue; }
  $created[] = [(int)$id, 'Коллекция Rush '.$n, (int)$e['ID']];
}
echo json_encode(['created'=>$created, 'skipped'=>$skipped], JSON_UNESCAPED_UNICODE);
""",
        {"names": names},
    )
    state.setdefault("pages_created", []).extend(res["created"])
    save_state(state)
    print(json.dumps(res, ensure_ascii=False, indent=1))


CHECK_PHP = r"""
$out = [];
foreach ($D['ids'] as $art => $id) {
  $el = CIBlockElement::GetList([], ['ID'=>$id], false, false, ['ID','ACTIVE','NAME','IBLOCK_SECTION_ID','DETAIL_PICTURE','PREVIEW_PICTURE','DETAIL_PAGE_URL','PROPERTY_COLLECTION_HL','PROPERTY_IN_STOCK','PROPERTY_BRAND'])->GetNext();
  $price = CPrice::GetBasePrice($id); $prod = CCatalogProduct::GetByID($id);
  $out[$art] = ['id'=>(int)$id, 'active'=>$el['ACTIVE'], 'sec'=>(int)$el['IBLOCK_SECTION_ID'], 'pic'=>(int)$el['DETAIL_PICTURE'],
    'price'=>(float)$price['PRICE'], 'qty'=>(int)$prod['QUANTITY'], 'measure'=>(int)$prod['MEASURE'], 'coll'=>$el['PROPERTY_COLLECTION_HL_VALUE'],
    'stock'=>$el['PROPERTY_IN_STOCK_VALUE'], 'brand'=>(int)$el['PROPERTY_BRAND_VALUE'], 'url'=>$el['DETAIL_PAGE_URL']];
}
echo json_encode($out, JSON_UNESCAPED_UNICODE);
"""


def stage_check(products: list[dict], activate: bool = False) -> None:
    state = load_state()
    res = run(CHECK_PHP, {"ids": state["ids"]})
    by_art = {p["article"]: p for p in products}
    bad = {}
    for art, r in res.items():
        p = by_art[art]
        problems = [
            k
            for k, ok in [
                ("pic", r["pic"] > 0),
                ("price", abs(r["price"] - p["price_retail"]) < 0.01),
                ("qty", r["qty"] == 500),
                ("measure", r["measure"] == 5),
                ("stock", r["stock"] == "Да"),
                ("brand", r["brand"] == 41765),
                ("coll", bool(r["coll"]) == bool(p["collection_name"])),
                ("sec", r["sec"] > 0),
            ]
            if not ok
        ]
        if problems:
            bad[art] = problems
    print("проверено", len(res), "с проблемами", len(bad), bad)
    if activate:
        # IN_STOCK пересчитывает Аспро (CMaxEvents::DoIBlockAfterSave) при сохранении: у выключенного — «Нет»
        good = [r["id"] for art, r in res.items() if set(bad.get(art, [])) <= {"stock"}]
        out = run(
            r"""
$el = new CIBlockElement(); $n = 0;
foreach ($D['ids'] as $id) { if ($el->Update($id, ['ACTIVE'=>'Y'])) $n++; \Bitrix\Iblock\PropertyIndex\Manager::updateElementIndex(61, $id); }
echo json_encode(['activated'=>$n]);
""",
            {"ids": good},
        )
        state["activated"] = good
        save_state(state)
        print(out)
    state["check"] = {"bad": bad, "urls": {a: r["url"] for a, r in res.items()}}
    save_state(state)


def main() -> None:
    xlsx, stage = Path(sys.argv[1]), sys.argv[2]
    products = load_products(xlsx)
    {
        "dry": stage_dry,
        "content": stage_content,
        "fix": stage_fix,
        "photos": stage_photos,
        "pages": stage_pages,
        "check": stage_check,
        "activate": lambda ps: stage_check(ps, activate=True),
    }[stage](products)


if __name__ == "__main__":
    main()
