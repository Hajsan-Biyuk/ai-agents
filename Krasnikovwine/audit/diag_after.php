<?php
// Замер «после» для отчёта: только чтение. Записи покупателей, журнал, агенты, поиск, размер БД.
use Bitrix\Main\Application;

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
        echo implode(" | ", array_map(fn($v) => (string) $v, $r)) . "\n";
    }
};

$p("NOW", $q("SELECT NOW()"));
$p(
    "fuser created by hour (16.12)",
    $q(
        "SELECT DATE_FORMAT(DATE_INSERT,'%H') h, COUNT(*) FROM b_sale_fuser WHERE DATE_INSERT >= '2026-12-16 00:00:00' GROUP BY h ORDER BY h",
    ),
);
$p("fuser total", $q("SELECT COUNT(*) FROM b_sale_fuser"));
$p(
    "event_log by hour (16.12, type)",
    $q(
        "SELECT DATE_FORMAT(TIMESTAMP_X,'%H') h, AUDIT_TYPE_ID, COUNT(*) FROM b_event_log WHERE TIMESTAMP_X >= '2026-12-16 00:00:00' GROUP BY h, AUDIT_TYPE_ID ORDER BY h",
    ),
);
$p("event_log total", $q("SELECT COUNT(*) FROM b_event_log"));
$p(
    "stat hits by hour (16.12)",
    $q(
        "SELECT DATE_FORMAT(DATE_HIT,'%H') h, COUNT(*) FROM b_stat_hit WHERE DATE_HIT >= '2026-12-16 00:00:00' GROUP BY h ORDER BY h",
    ),
);
$p(
    "agents (active | active interval<=180)",
    $q(
        "SELECT SUM(ACTIVE='Y'), SUM(ACTIVE='Y' AND AGENT_INTERVAL<=180) FROM b_agent",
    ),
);
$p(
    "search_content iblock",
    $q(
        "SELECT PARAM2, COUNT(*) FROM b_search_content WHERE MODULE_ID='iblock' GROUP BY PARAM2",
    ),
);
$p(
    "basket no order",
    $q("SELECT COUNT(*) FROM b_sale_basket WHERE ORDER_ID IS NULL"),
);
$p(
    "DB total (tables | data MB | index MB | free MB)",
    $q(
        "SELECT COUNT(*), ROUND(SUM(DATA_LENGTH)/1048576), ROUND(SUM(INDEX_LENGTH)/1048576), ROUND(SUM(DATA_FREE)/1048576) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()",
    ),
);
$p(
    "b_stat_* MB (data+index | free)",
    $q(
        "SELECT ROUND(SUM(DATA_LENGTH+INDEX_LENGTH)/1048576), ROUND(SUM(DATA_FREE)/1048576) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME LIKE 'b\\_stat%'",
    ),
);
$p(
    "options",
    $q(
        "SELECT NAME, VALUE FROM b_option WHERE MODULE_ID='main' AND NAME IN ('component_cache_on','use_minified_assets','optimize_css_files','optimize_js_files','move_js_to_body')",
    ),
);
