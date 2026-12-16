<?php
// Аудит БД krasnikovwine.ru — только чтение: размеры таблиц, мусор, параметры MySQL.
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
        echo implode(
            " | ",
            array_map(fn($v) => mb_substr((string) $v, 0, 110), $r),
        ) . "\n";
    }
};
$t0 = microtime(true);

echo "MODULES: " .
    implode(
        ", ",
        array_keys(\Bitrix\Main\ModuleManager::getInstalledModules()),
    ) .
    "\n";
$p(
    "SITE TEMPLATES",
    $q(
        "SELECT SITE_ID, `CONDITION`, SORT, TEMPLATE FROM b_site_template ORDER BY SITE_ID, SORT",
    ),
);
$p("VERSION", $q("SELECT VERSION()"));
$p(
    "VARIABLES",
    $q("SHOW VARIABLES WHERE Variable_name IN ('innodb_buffer_pool_size','query_cache_size','query_cache_type',
    'max_connections','slow_query_log','long_query_time','tmp_table_size','max_heap_table_size','innodb_flush_log_at_trx_commit',
    'table_open_cache','sql_mode','character_set_server','collation_server','innodb_file_per_table','transaction_isolation',
    'wait_timeout','innodb_log_file_size','key_buffer_size','join_buffer_size','sort_buffer_size','optimizer_switch')"),
);
$p(
    "STATUS",
    $q("SHOW GLOBAL STATUS WHERE Variable_name IN ('Uptime','Questions','Slow_queries','Threads_connected',
    'Created_tmp_disk_tables','Created_tmp_tables','Innodb_buffer_pool_reads','Innodb_buffer_pool_read_requests','Opened_tables',
    'Table_locks_waited','Innodb_row_lock_waits','Max_used_connections')"),
);

$p(
    "TOTAL (tables | data MB | index MB | free MB)",
    $q('SELECT COUNT(*), ROUND(SUM(DATA_LENGTH)/1048576), ROUND(SUM(INDEX_LENGTH)/1048576),
    ROUND(SUM(DATA_FREE)/1048576) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()'),
);
$p(
    "ENGINES",
    $q('SELECT ENGINE, COUNT(*), ROUND(SUM(DATA_LENGTH+INDEX_LENGTH)/1048576) MB FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE() GROUP BY ENGINE'),
);
$p(
    "COLLATIONS",
    $q(
        "SELECT TABLE_COLLATION, COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() GROUP BY TABLE_COLLATION",
    ),
);
$p(
    "TOP 50 (table | engine | rows~ | data MB | index MB | free MB)",
    $q('SELECT TABLE_NAME, ENGINE, TABLE_ROWS,
    ROUND(DATA_LENGTH/1048576,1), ROUND(INDEX_LENGTH/1048576,1), ROUND(DATA_FREE/1048576,1) FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE() ORDER BY DATA_LENGTH+INDEX_LENGTH DESC LIMIT 50'),
);
$p(
    "BY PREFIX (prefix | tables | MB)",
    $q("SELECT SUBSTRING_INDEX(SUBSTRING_INDEX(TABLE_NAME,'_',2),'_',-1) pr, COUNT(*),
    ROUND(SUM(DATA_LENGTH+INDEX_LENGTH)/1048576) MB FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()
    GROUP BY pr ORDER BY MB DESC LIMIT 30"),
);
$p(
    "TOP DATA_FREE",
    $q('SELECT TABLE_NAME, ROUND(DATA_FREE/1048576,1) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()
    ORDER BY DATA_FREE DESC LIMIT 15'),
);

// Мусор, который растёт сам
$p(
    "event_log (count | min | max)",
    $q("SELECT COUNT(*), MIN(TIMESTAMP_X), MAX(TIMESTAMP_X) FROM b_event_log"),
);
$p(
    "event_log by type",
    $q(
        "SELECT AUDIT_TYPE_ID, MODULE_ID, COUNT(*) n FROM b_event_log GROUP BY AUDIT_TYPE_ID, MODULE_ID ORDER BY n DESC LIMIT 15",
    ),
);
$p(
    "fuser (all | no user | min upd | older 90d)",
    $q('SELECT COUNT(*), SUM(USER_ID IS NULL OR USER_ID=0), MIN(DATE_UPDATE),
    SUM(DATE_UPDATE < NOW() - INTERVAL 90 DAY) FROM b_sale_fuser'),
);
$p(
    "basket (all | no order | no order >30d | no order >90d | min)",
    $q('SELECT COUNT(*), SUM(ORDER_ID IS NULL),
    SUM(ORDER_ID IS NULL AND DATE_UPDATE < NOW() - INTERVAL 30 DAY), SUM(ORDER_ID IS NULL AND DATE_UPDATE < NOW() - INTERVAL 90 DAY),
    MIN(DATE_UPDATE) FROM b_sale_basket'),
);
$p(
    "fuser without basket and order",
    $q(
        "SELECT COUNT(*) FROM b_sale_fuser f WHERE NOT EXISTS (SELECT 1 FROM b_sale_basket b WHERE b.FUSER_ID=f.ID)",
    ),
);
$p(
    "orders (count | min | max | last 30d)",
    $q(
        "SELECT COUNT(*), MIN(DATE_INSERT), MAX(DATE_INSERT), SUM(DATE_INSERT > NOW() - INTERVAL 30 DAY) FROM b_sale_order",
    ),
);
$p(
    "sale_order_change (count | min)",
    $q("SELECT COUNT(*), MIN(DATE_CREATE) FROM b_sale_order_change"),
);
$p(
    "mail b_event (count | success | min)",
    $q(
        "SELECT SUCCESS_EXEC, COUNT(*), MIN(DATE_INSERT) FROM b_event GROUP BY SUCCESS_EXEC",
    ),
);
$p(
    "viewed catalog (count | min)",
    $q("SELECT COUNT(*), MIN(DATE_VISIT) FROM b_catalog_viewed_product"),
);
$p("viewed sale (count)", $q("SELECT COUNT(*) FROM b_sale_viewed_product"));
$p(
    "search_content by module",
    $q(
        "SELECT MODULE_ID, PARAM2, COUNT(*) FROM b_search_content GROUP BY MODULE_ID, PARAM2",
    ),
);
$p(
    "search phrase (count | min)",
    $q("SELECT COUNT(*), MIN(DATE_STAT) FROM b_search_phrase"),
);
$p(
    "stat guest/session/hit/path",
    $q("SELECT 'guest', COUNT(*), MIN(FIRST_DATE) FROM b_stat_guest UNION ALL
    SELECT 'session', COUNT(*), MIN(DATE_FIRST) FROM b_stat_session UNION ALL SELECT 'hit', COUNT(*), MIN(DATE_HIT) FROM b_stat_hit"),
);
$p(
    "stat options days",
    $q(
        "SELECT NAME, VALUE FROM b_option WHERE MODULE_ID='statistic' AND (NAME LIKE '%DAYS%' OR NAME LIKE 'SAVE_%')",
    ),
);
$p(
    "sec session (count | min)",
    $q("SELECT COUNT(*), MIN(DATE_ACTIVE) FROM b_sec_session"),
);
$p("sec filter mask/log", $q("SELECT COUNT(*) FROM b_sec_filter_mask"));
$p(
    "perfmon",
    $q(
        "SELECT 'hit', COUNT(*) FROM b_perf_hit UNION ALL SELECT 'sql', COUNT(*) FROM b_perf_sql UNION ALL SELECT 'err', COUNT(*) FROM b_perf_error",
    ),
);
$p("xml_tree", $q("SELECT COUNT(*) FROM b_xml_tree"));
$p("cache_tag", $q("SELECT COUNT(*) FROM b_cache_tag"));
$p("captcha", $q("SELECT COUNT(*) FROM b_captcha"));
$p(
    "user (count | stored_auth | hit_auth)",
    $q(
        "SELECT (SELECT COUNT(*) FROM b_user), (SELECT COUNT(*) FROM b_user_stored_auth), (SELECT COUNT(*) FROM b_user_hit_auth)",
    ),
);
$p(
    "files (module | count | MB)",
    $q(
        "SELECT MODULE_ID, COUNT(*), ROUND(SUM(FILE_SIZE)/1048576) FROM b_file GROUP BY MODULE_ID ORDER BY 3 DESC LIMIT 12",
    ),
);
$p("undo", $q("SELECT COUNT(*) FROM b_undo"));
$p(
    "agent errors in log (last 7d)",
    $q("SELECT AUDIT_TYPE_ID, LEFT(DESCRIPTION,150), COUNT(*) FROM b_event_log WHERE SEVERITY IN ('ERROR','WARNING')
    AND TIMESTAMP_X > NOW() - INTERVAL 7 DAY GROUP BY AUDIT_TYPE_ID, LEFT(DESCRIPTION,150) ORDER BY 3 DESC LIMIT 10"),
);
$p(
    "iblock 4 props (count | multiple)",
    $q(
        'SELECT COUNT(*), SUM(MULTIPLE="Y") FROM b_iblock_property WHERE IBLOCK_ID=4',
    ),
);
$p(
    "iblock_element_property rows by iblock",
    $q(
        "SELECT e.IBLOCK_ID, COUNT(*) FROM b_iblock_element_property p JOIN b_iblock_element e ON e.ID=p.IBLOCK_ELEMENT_ID GROUP BY e.IBLOCK_ID",
    ),
);
$p(
    "iblock 4 sections (all | active)",
    $q(
        'SELECT COUNT(*), SUM(ACTIVE="Y") FROM b_iblock_section WHERE IBLOCK_ID=4',
    ),
);
$p(
    "facet index tables",
    $q(
        "SELECT TABLE_NAME, TABLE_ROWS FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE 'b_iblock_4_%'",
    ),
);
$p(
    "iblock 4 property index",
    $q(
        "SELECT NAME, VALUE FROM b_option WHERE MODULE_ID='iblock' AND NAME LIKE '%property_index%'",
    ),
);
$p(
    "iblock fields PROPERTY_INDEX",
    $q("SELECT ID, PROPERTY_INDEX FROM b_iblock WHERE ID IN (4,8)"),
);
printf("\ntime %.1fs\n", microtime(true) - $t0);
