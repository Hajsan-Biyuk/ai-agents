<?php
// Опт (28.12.2026): плитка и керамогранит — цена за м², заказ только целыми плитками.
// Шаг заказа — штатный коэффициент единицы измерения Битрикса (b_catalog_measure_ratio). Его значение берём из свойства 1С
// «Коэффициент единицы измерения» — это площадь одной плитки в м². Нет свойства — товар ведёт себя как раньше.
// Откат: убрать require в init.php и вернуть плиткам RATIO = 1.

// Обмен 1С ставит новым товарам шаг 1, поэтому после каждой загрузки выставляем плиткам свой.
AddEventHandler("catalog", "OnSuccessCatalogImport1C", "atriumOptTileRatioSync");
// Любое попадание в корзину (каталог, повтор заказа, вкладка со старой страницей) — количество вверх до целой плитки.
\Bitrix\Main\EventManager::getInstance()->addEventHandler("sale", "OnSaleBasketItemBeforeSaved", "atriumOptTileRound");
// Подпись под счётчиком в карточке: «м2 = 3 шт.» (число дальше обновляет custom.js).
AddEventHandler("aspro.max", "OnAsproShowItemCounter", "atriumOptTileCounter");

/** Площадь плитки в м² по товарам: [ID => 0.36]. Без $productId — все плитки каталога. */
function atriumOptTileRatios($productId = 0)
{
    global $DB;
    $res = $DB->Query(
        "SELECT v.IBLOCK_ELEMENT_ID ID, v.VALUE
        FROM b_iblock_property p
        JOIN b_iblock_element_property v ON v.IBLOCK_PROPERTY_ID = p.ID
        JOIN b_catalog_product c ON c.ID = v.IBLOCK_ELEMENT_ID
        JOIN b_catalog_measure m ON m.ID = c.MEASURE AND m.CODE = 55
        WHERE p.IBLOCK_ID = 80 AND p.CODE = 'KOEFFITSIENT_EDINITSY_IZMERENIYA'" .
            ($productId ? " AND v.IBLOCK_ELEMENT_ID = " . (int) $productId : ""),
    );
    $out = [];
    while ($row = $res->Fetch()) {
        $ratio = (float) str_replace(",", ".", trim($row["VALUE"]));
        if ($ratio > 0) {
            $out[(int) $row["ID"]] = $ratio;
        }
    }
    return $out;
}

/** Площадь одной плитки или 0, если товар продаётся не плитками. */
function atriumOptTileRatio($productId)
{
    static $cache = [];
    $productId = (int) $productId;
    if (!isset($cache[$productId])) {
        $cache[$productId] = $productId > 0 ? atriumOptTileRatios($productId)[$productId] ?? 0 : 0;
    }
    return $cache[$productId];
}

/** Сколько целых плиток нужно на столько метров (вверх). */
function atriumOptTilePieces($m2, $ratio)
{
    return max(1, (int) ceil(round($m2 / $ratio, 6)));
}

function atriumOptTileRatioSync()
{
    if (!\Bitrix\Main\Loader::includeModule("iblock") || !\Bitrix\Main\Loader::includeModule("catalog")) {
        return 0;
    }
    $tiles = atriumOptTileRatios();
    if (!$tiles) {
        return 0;
    }
    $current = [];
    $res = \Bitrix\Catalog\MeasureRatioTable::getList([
        "filter" => ["@PRODUCT_ID" => array_keys($tiles), "=IS_DEFAULT" => "Y"],
        "select" => ["ID", "PRODUCT_ID", "RATIO"],
    ]);
    while ($row = $res->fetch()) {
        $current[(int) $row["PRODUCT_ID"]] = $row;
    }
    $changed = 0;
    foreach ($tiles as $id => $ratio) {
        if (!isset($current[$id])) {
            \Bitrix\Catalog\MeasureRatioTable::add(["PRODUCT_ID" => $id, "RATIO" => $ratio, "IS_DEFAULT" => "Y"]);
        } elseif (abs($current[$id]["RATIO"] - $ratio) > 0.00001) {
            \Bitrix\Catalog\MeasureRatioTable::update($current[$id]["ID"], ["RATIO" => $ratio]);
        } else {
            continue;
        }
        $changed++;
    }
    if ($changed) {
        CIBlock::clearIblockTagCache(80);
    }
    return $changed;
}

function atriumOptTileRound(\Bitrix\Main\Event $event)
{
    $item = $event->getParameter("ENTITY");
    // состав уже созданного заказа меняет менеджер — его не трогаем
    if ($item->getField("MEASURE_CODE") != 55 || $item->getQuantity() <= 0 || $item->getCollection()->getOrder()) {
        return;
    }
    $ratio = atriumOptTileRatio($item->getProductId());
    if (!$ratio) {
        return;
    }
    $quantity = round(atriumOptTilePieces($item->getQuantity(), $ratio) * $ratio, 4);
    if (abs($quantity - $item->getQuantity()) > 0.0001) {
        $item->setFieldNoDemand("QUANTITY", $quantity);
    }
}

function atriumOptTileCounter($basketData, $item, $itemIds, $params, &$html)
{
    if (!preg_match('/data-item="(\d+)"/', (string) $html, $m) || !($ratio = atriumOptTileRatio($m[1]))) {
        return;
    }
    $pieces = atriumOptTilePieces($basketData["MIN_QUANTITY_BUY"] ?: $ratio, $ratio);
    $label = ' = <span class="opt-pcs" data-tile="' . $ratio . '">' . $pieces . "</span> шт.</div>";
    if (strpos($html, "item-measure-text") !== false) {
        $html = preg_replace('#(<div class="item-measure-text[^>]*>)\s*(.*?)\s*</div>#s', '$1$2' . $label, $html, 1);
    } else {
        // быстрый просмотр единицу не выводит — добавляем строку сразу под счётчиком
        $html = preg_replace(
            '#(</span>\s*</div>)((?:\s*</div>)?\s*)$#',
            '$1<div class="item-measure-text text-center">м2' . $label . '$2',
            $html,
            1,
        );
    }
}
