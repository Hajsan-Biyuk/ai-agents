<?php
// Проверка на ошибки после правок 16.12: только чтение. Журнал, лог PHP, агенты, заказы, корзины, свежие цены.
use Bitrix\Main\Application;
use Bitrix\Main\Config\Configuration;

$c = Application::getConnection();
$q = function ($sql) use ($c) {
    try {
        return $c->query($sql)->fetchAll();
    } catch (\Throwable $e) {
        return "ERR " . $e->getMessage();
    }
};
$p = function ($title, $rows) {
    echo "\n== $title\n";
    if (is_string($rows)) {
        echo $rows . "\n";
        return;
    }
    foreach ($rows as $r) {
        echo implode(
            " | ",
            array_map(fn($v) => mb_substr((string) $v, 0, 220), $r),
        ) . "\n";
    }
};

$p("NOW", $q("SELECT NOW()"));
$p(
    "event_log 15-16.12 by type (кроме бриджа)",
    $q(
        "SELECT DATE(TIMESTAMP_X) d, SEVERITY, MODULE_ID, AUDIT_TYPE_ID, COUNT(*) FROM b_event_log WHERE TIMESTAMP_X >= '2026-12-15 00:00:00' AND REQUEST_URI NOT LIKE '%bridge.php%' GROUP BY d, SEVERITY, MODULE_ID, AUDIT_TYPE_ID ORDER BY d, COUNT(*) DESC",
    ),
);
$p(
    "event_log 16.12 не SECURITY_REDIRECT, последние 25",
    $q(
        "SELECT TIMESTAMP_X, SEVERITY, AUDIT_TYPE_ID, ITEM_ID, LEFT(REQUEST_URI,90), LEFT(REPLACE(DESCRIPTION,'\n',' '),200) FROM b_event_log WHERE TIMESTAMP_X >= '2026-12-16 00:00:00' AND AUDIT_TYPE_ID <> 'SECURITY_REDIRECT' AND REQUEST_URI NOT LIKE '%bridge.php%' ORDER BY ID DESC LIMIT 25",
    ),
);

// Лог PHP и лог исключений Битрикса: только путь, размер, свежие строки с ошибками
$exc = Configuration::getValue("exception_handling");
echo "\n== exception_handling: debug=" .
    var_export($exc["debug"] ?? null, true) .
    " log=" .
    var_export($exc["log"]["settings"]["file"] ?? null, true) .
    "\n";
$files = array_filter([
    ini_get("error_log"),
    !empty($exc["log"]["settings"]["file"])
        ? $_SERVER["DOCUMENT_ROOT"] .
            "/" .
            ltrim($exc["log"]["settings"]["file"], "/")
        : null,
    defined("LOG_FILENAME") ? LOG_FILENAME : null,
]);
echo "log_errors=" .
    ini_get("log_errors") .
    " display_errors=" .
    ini_get("display_errors") .
    " error_reporting=" .
    error_reporting() .
    "\n";
foreach (array_unique($files) as $f) {
    if (!is_file($f)) {
        echo "-- $f: нет файла\n";
        continue;
    }
    echo "-- $f: " .
        round(filesize($f) / 1024) .
        " КБ, изменён " .
        date("d.m H:i", filemtime($f)) .
        "\n";
    $fh = fopen($f, "r");
    $size = filesize($f);
    fseek($fh, max(0, $size - 400000));
    $tail = stream_get_contents($fh);
    fclose($fh);
    $lines = preg_split("/\r?\n/", $tail);
    $hits = [];
    foreach ($lines as $l) {
        if (preg_match("/fatal|error|warning|exception|uncaught/i", $l)) {
            // Без ПДн: телефоны и почты маскируем
            $l = preg_replace("/\+?\d[\d\s\-()]{8,}\d/", "[тел]", $l);
            $l = preg_replace("/[\w.+-]+@[\w.-]+/", "[почта]", $l);
            $hits[] = mb_substr($l, 0, 260);
        }
    }
    echo "строк с ошибками в хвосте: " . count($hits) . "\n";
    $uniq = [];
    foreach ($hits as $h) {
        $k = preg_replace("/^\S+\s+\S+\s+|\d+/", "", $h);
        $uniq[$k] = ($uniq[$k] ?? 0) + 1;
    }
    arsort($uniq);
    foreach (array_slice($uniq, 0, 15, true) as $k => $n) {
        echo "  ×$n $k\n";
    }
    foreach (array_slice($hits, -8) as $h) {
        echo "  last: $h\n";
    }
}

$p(
    "agents: активные просроченные > 1 ч или зависшие RUNNING",
    $q(
        "SELECT ID, MODULE_ID, LEFT(NAME,90), LAST_EXEC, NEXT_EXEC, RUNNING FROM b_agent WHERE ACTIVE='Y' AND (NEXT_EXEC < NOW() - INTERVAL 1 HOUR OR RUNNING='Y') ORDER BY NEXT_EXEC LIMIT 30",
    ),
);
$p(
    "заказы по дням (10 дней)",
    $q(
        "SELECT DATE(DATE_INSERT) d, COUNT(*), SUM(CANCELED='Y') FROM b_sale_order WHERE DATE_INSERT >= NOW() - INTERVAL 10 DAY GROUP BY d ORDER BY d",
    ),
);
$p(
    "последние 5 заказов (время, статус, сумма, позиций)",
    $q(
        "SELECT o.ID, o.DATE_INSERT, o.STATUS_ID, o.PRICE, (SELECT COUNT(*) FROM b_sale_basket b WHERE b.ORDER_ID=o.ID) FROM b_sale_order o ORDER BY o.ID DESC LIMIT 5",
    ),
);
$p(
    "добавления в корзину по дням (7 дней)",
    $q(
        "SELECT DATE(DATE_INSERT) d, COUNT(*), COUNT(DISTINCT FUSER_ID) FROM b_sale_basket WHERE DATE_INSERT >= NOW() - INTERVAL 7 DAY GROUP BY d ORDER BY d",
    ),
);
$p(
    "добавления в корзину 16.12 по часам",
    $q(
        "SELECT DATE_FORMAT(DATE_INSERT,'%H') h, COUNT(*) FROM b_sale_basket WHERE DATE_INSERT >= '2026-12-16 00:00:00' GROUP BY h ORDER BY h",
    ),
);
$p(
    "отзывы/формы: почтовые события по дням (3 дня)",
    $q(
        "SELECT DATE(DATE_INSERT) d, EVENT_NAME, SUCCESS_EXEC, COUNT(*) FROM b_event WHERE DATE_INSERT >= NOW() - INTERVAL 3 DAY GROUP BY d, EVENT_NAME, SUCCESS_EXEC ORDER BY d",
    ),
);
$p(
    "почта не отправлена (SUCCESS_EXEC not Y) всего",
    $q(
        "SELECT SUCCESS_EXEC, COUNT(*), MIN(DATE_INSERT), MAX(DATE_INSERT) FROM b_event WHERE SUCCESS_EXEC <> 'Y' GROUP BY SUCCESS_EXEC",
    ),
);
$p("b_cache_tag строк", $q("SELECT COUNT(*) FROM b_cache_tag"));
$p(
    "обмен 1С: последние изменения товаров и цен",
    $q(
        "SELECT 'elem', MAX(TIMESTAMP_X) FROM b_iblock_element WHERE IBLOCK_ID=4 UNION ALL SELECT 'price', MAX(TIMESTAMP_X) FROM b_catalog_price UNION ALL SELECT 'store', MAX(DATE_MODIFY) FROM b_catalog_store_product",
    ),
);

// Свежие цены: 12 активных товаров с последней сменой цены
$rows = $q(
    "SELECT p.PRODUCT_ID, p.PRICE, p.CATALOG_GROUP_ID, p.TIMESTAMP_X FROM b_catalog_price p JOIN b_iblock_element e ON e.ID=p.PRODUCT_ID AND e.ACTIVE='Y' AND e.IBLOCK_ID=4 ORDER BY p.TIMESTAMP_X DESC LIMIT 12",
);
echo "\n== свежие цены (id | цена | группа | изменена | url)\n";
if (is_array($rows) && \Bitrix\Main\Loader::includeModule("iblock")) {
    foreach ($rows as $r) {
        $el = \CIBlockElement::GetList(
            [],
            ["ID" => $r["PRODUCT_ID"], "CHECK_PERMISSIONS" => "N"],
            false,
            false,
            ["ID", "DETAIL_PAGE_URL", "IBLOCK_SECTION_ID", "ACTIVE"],
        )->GetNext();
        $sec = $el
            ? \CIBlockSection::GetByID($el["IBLOCK_SECTION_ID"])->Fetch()
            : null;
        echo implode(" | ", [
            $r["PRODUCT_ID"],
            $r["PRICE"],
            $r["CATALOG_GROUP_ID"],
            $r["TIMESTAMP_X"],
            $el["DETAIL_PAGE_URL"] ?? "-",
            ($sec["ACTIVE"] ?? "-") . "/" . ($sec["GLOBAL_ACTIVE"] ?? "-"),
        ]) . "\n";
    }
}
$p("группы цен", $q("SELECT ID, NAME, BASE FROM b_catalog_group"));
