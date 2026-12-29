<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}
// Акция 29.12.2026 – 11.01.2027: процент скидки на 7 выставочных кухонь +11 пунктов (−70% → −81%).
// Цены и надписи меняются в базе, поэтому видны везде: посадка, каталог, карточка, корзина, главная.
// Включить / проверить / вернуть — Richcomfort/sale/promo.php. Возврат сам: агент в RC_PROMO_END.
// Возврат трогает только то, что осталось как при включении: исправили цену руками — она останется.
const RC_PROMO_END = "11.01.2027 20:00:00"; // время сервера — Москва

/** [инфоблок, элемент, поле или свойство, было, стало] */
function rc_promo_pairs()
{
    $pairs = [];
    $fmt = fn($v) => number_format($v, 0, "", " ") . " #CURRENCY#";
    // [инфоблок, товар, цена, новая цена (цена − 11% от PRICEOLD), FILTER_PRICE, плашка, новая плашка]
    $goods = [
        [187, 19208, 780990, 609172, 780000, "-50%", "-61%"], // №4: PRICEOLD пуст, цена фабрики выведена из −50% — 1 561 980
        [187, 1571, 980000, 521670, 980000, "-70%", "-87%"], // №10
        [187, 1570, 1339990, 848660, 1339990, "-70%", "-81%"], // №8
        [187, 1569, 1789000, 1055670, 1789000, "-70%", "-84%"], // №9
        [187, 1566, 2139990, 1589990, 2139990, "-70%", "-68%"], // №2: по ценам было −57%, плашка каталога завышала
        [187, 19194, 2990990, 2331872, 2990990, "-50%", "-61%"], // №12
        // №5 — три комплектации, плашки в каталоге нет
        [165, 1559, 1790000, 1082337, 1790000, "", ""],
        [165, 1560, 2190000, 1482337, 2190000, "", ""],
        [165, 1612, 2490000, 1782337, 2490000, "", ""],
    ];
    foreach ($goods as [$ib, $id, $p, $new, $filter, $badge, $newBadge]) {
        $pairs[] = [$ib, $id, "PRICE", $fmt($p), $fmt($new)];
        $pairs[] = [$ib, $id, "FILTER_PRICE", (string) $filter, (string) $new];
        if ($badge !== "") {
            $pairs[] = [$ib, $id, "SALE_TEXT", $badge, $newBadge];
        }
    }
    return array_merge($pairs, [
        // главная: первый экран
        [194, 19215, "PREVIEW_TEXT", "скидкой до 70%", "скидкой до 81%"],
        [194, 19215, "CARD_BIG", "до −70%", "до −81%"],
        [194, 19215, "CARD_TEXT", "от 780 990 ₽", "от 521 670 ₽"],
        [194, 19215, "MBAR_TEXT", "−70%", "−81%"],
        // акция: список акций, главная, блок на страницах кухонь
        [183, 1563, "NAME", "до 70%", "до 81%"],
        [183, 1563, "SALE_NUMBER", "-70%", "-81%"],
        // посадка распродажи («от …» там считается само)
        [195, 19216, "HERO_KPI", "до −70%", "до −81%"],
        [195, 19216, "HERO_T2", "в 2–4 раза дешевле", "в 2,5–8 раз дешевле"],
        [195, 19216, "HERO_TICKS", "от 2,8 до 4,9 млн ₽", "от 3,4 до 5,6 млн ₽"],
        [195, 19216, "CMP_ROWS", "1 339 990 ₽", "848 660 ₽"],
    ]);
}

/** true — включить, false — вернуть как было. Возвращает "": агент после этого удаляется. */
function rc_promo_set($on, &$log = [])
{
    \Bitrix\Main\Loader::includeModule("iblock");
    $ibs = [];
    foreach (rc_promo_pairs() as [$ib, $id, $code, $was, $now]) {
        [$from, $to] = $on ? [$was, $now] : [$now, $was];
        $isField = in_array($code, ["NAME", "PREVIEW_TEXT"], true);
        $ob = CIBlockElement::GetList([], ["IBLOCK_ID" => $ib, "ID" => $id], false, false, ["ID", "IBLOCK_ID", "NAME", "PREVIEW_TEXT"])->GetNextElement();
        $cur = !$ob ? "" : ($isField ? $ob->GetFields()["~" . $code] : $ob->GetProperty($code)["~VALUE"] ?? "");
        $new = str_replace($from, $to, $cur, $found); // у множественного свойства — массив строк
        if (!$found) {
            $log[] = "ПРОПУСК {$id} {$code}: нет «{$from}», сейчас " . json_encode($cur, JSON_UNESCAPED_UNICODE);
            continue;
        }
        if ($isField) {
            $el = new CIBlockElement();
            if (!$el->Update($id, [$code => $new])) {
                $log[] = "ОШИБКА {$id} {$code}: " . $el->LAST_ERROR;
                continue;
            }
        } else {
            CIBlockElement::SetPropertyValuesEx($id, $ib, [$code => $new]);
        }
        \Bitrix\Iblock\PropertyIndex\Manager::updateElementIndex($ib, $id);
        $ibs[$ib] = $ib;
        $log[] = "ok {$id} {$code}: {$from} → {$to}";
    }
    foreach ($ibs as $ib) {
        CIBlock::clearIblockTagCache($ib);
    }
    \Bitrix\Main\Composite\Page::getInstance()->deleteAll();
    return "";
}
