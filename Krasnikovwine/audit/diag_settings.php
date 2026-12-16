<?php
// Аудит скорости krasnikovwine.ru — только чтение: окружение, настройки Битрикса, агенты, модули.
use Bitrix\Main\Application;
use Bitrix\Main\Config\Configuration;
use Bitrix\Main\Config\Option;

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

echo "== ENV\n";
echo "PHP " . PHP_VERSION . " " . PHP_SAPI . "\n";
echo "Bitrix " . SM_VERSION . " (" . SM_VERSION_DATE . ")\n";
foreach (
    [
        "memory_limit",
        "max_execution_time",
        "realpath_cache_size",
        "opcache.enable",
        "opcache.memory_consumption",
        "opcache.max_accelerated_files",
        "opcache.revalidate_freq",
        "opcache.validate_timestamps",
        "opcache.jit",
        "session.save_handler",
        "session.save_path",
        "session.gc_maxlifetime",
        "session.gc_probability",
        "zlib.output_compression",
        "disable_functions",
        "open_basedir",
    ]
    as $k
) {
    echo "$k=" . mb_substr((string) ini_get($k), 0, 200) . "\n";
}
if (function_exists("opcache_get_status")) {
    $s = @opcache_get_status(false);
    if ($s) {
        $m = $s["memory_usage"];
        $st = $s["opcache_statistics"];
        printf(
            "opcache on=%d used=%dM free=%dM wasted=%dM hit=%.1f%% keys=%d/%d oom=%d restarts=%d\n",
            $s["opcache_enabled"],
            $m["used_memory"] / 1048576,
            $m["free_memory"] / 1048576,
            $m["wasted_memory"] / 1048576,
            $st["opcache_hit_rate"],
            $st["num_cached_keys"],
            $st["max_cached_keys"],
            $st["oom_restarts"],
            $st["manual_restarts"] + $st["hash_restarts"],
        );
    } else {
        echo "opcache_get_status=false\n";
    }
}
echo "loadavg=" .
    implode(" ", (array) @sys_getloadavg()) .
    " cpus=" .
    substr_count((string) @file_get_contents("/proc/cpuinfo"), "processor\t") .
    "\n";
$dr = $_SERVER["DOCUMENT_ROOT"];
printf(
    "disk free=%.1fG total=%.1fG\n",
    @disk_free_space($dr) / 1e9,
    @disk_total_space($dr) / 1e9,
);

echo "\n== CONSTANTS\n";
foreach (
    [
        "BX_COMP_MANAGED_CACHE",
        "BX_CACHE_TYPE",
        "BX_CACHE_SID",
        "BX_CRONTAB_SUPPORT",
        "BX_CRONTAB",
        "BX_UTF",
        "LOG_FILENAME",
        "BX_TEMPORARY_FILES_DIRECTORY",
        "BX_SECURITY_SESSION_VIRTUAL",
        "BX_STATISTIC_BUFFER_USED",
        "BX_NO_ACCELERATOR_RESET",
        "BX_DISABLE_INDEX_PAGE",
        "BX_FILE_PERMISSIONS",
        "SITE_TEMPLATE_ID",
    ]
    as $k
) {
    echo $k . "=" . (defined($k) ? var_export(constant($k), true) : "—") . "\n";
}

echo "\n== .settings.php\n";
$cfg = Configuration::getInstance();
echo "cache=" . json_encode($cfg->get("cache"), JSON_UNESCAPED_UNICODE) . "\n";
echo "session=" .
    json_encode($cfg->get("session"), JSON_UNESCAPED_UNICODE) .
    "\n";
$eh = $cfg->get("exception_handling");
echo "debug=" .
    var_export($eh["debug"] ?? null, true) .
    " log=" .
    json_encode($eh["log"] ?? null, JSON_UNESCAPED_UNICODE) .
    "\n";
$con = $cfg->get("connections")["default"] ?? [];
echo "db=" .
    ($con["className"] ?? "?") .
    " host=" .
    ($con["host"] ?? "?") .
    "\n";

echo "\n== OPTIONS main\n";
foreach (
    [
        "component_cache_on",
        "optimize_css_files",
        "optimize_js_files",
        "use_minified_assets",
        "move_js_to_body",
        "compres_css_js_files",
        "agents_use_crontab",
        "check_agents",
        "mail_event_bulk",
        "event_log_cleanup_days",
        "event_log_logout",
        "event_log_login_success",
        "event_log_login_fail",
        "event_log_register",
        "event_log_user_edit",
        "event_log_group_policy",
        "event_log_module_access",
        "event_log_file_access",
        "event_log_task",
        "event_log_marketplace",
        "update_devsrv",
        "error_reporting",
        "save_original_file_name",
        "disk_space",
        "session_expand",
        "session_show_message",
        "use_secure_password_cookies",
        "use_hot_keys",
        "stable_versions_only",
        "collect_geonames",
        "track_outgoing_emails_read",
        "auth_multisite",
        "bx_fast_download",
    ]
    as $k
) {
    echo $k . "=" . mb_substr(Option::get("main", $k, "(def)"), 0, 80) . "\n";
}

echo "\n== COMPOSITE\n";
if (class_exists("\Bitrix\Main\Composite\Helper")) {
    echo "isOn=" .
        var_export(\Bitrix\Main\Composite\Helper::isOn(), true) .
        "\n";
    $co = \Bitrix\Main\Composite\Helper::getOptions();
    foreach (
        [
            "COMPOSITE",
            "AUTO_COMPOSITE",
            "STORAGE",
            "ONLY_PARAMETERS",
            "INCLUDE_MASK",
            "EXCLUDE_MASK",
            "EXCLUDE_PARAMS",
            "NO_PARAMETERS",
            "GROUPS",
            "FILE_QUOTA",
            "BANNER_BGCOLOR",
            "AUTO_UPDATE",
            "AUTO_UPDATE_TTL",
            "DOMAINS",
        ]
        as $k
    ) {
        echo $k .
            "=" .
            mb_substr(
                json_encode($co[$k] ?? null, JSON_UNESCAPED_UNICODE),
                0,
                200,
            ) .
            "\n";
    }
}

$p("MODULES", [
    [
        implode(
            ", ",
            array_keys(\Bitrix\Main\ModuleManager::getInstalledModules()),
        ),
    ],
]);
$p(
    "OPTIONS statistic/perfmon/search/security (short values)",
    $q("SELECT MODULE_ID, NAME, LEFT(VALUE,60) V FROM b_option
    WHERE MODULE_ID IN ('statistic','perfmon','search','security','sale','catalog','iblock','fileman') AND LENGTH(VALUE) < 200
    AND (NAME LIKE '%DAYS%' OR NAME LIKE 'SAVE_%' OR NAME LIKE '%active%' OR NAME LIKE '%ACTIVE%' OR NAME LIKE '%cache%'
      OR NAME LIKE '%CACHE%' OR NAME LIKE '%log%' OR NAME LIKE '%LOG%' OR NAME LIKE '%stat%' OR NAME LIKE '%filter%'
      OR NAME LIKE '%session%' OR NAME LIKE '%index%' OR NAME LIKE '%viewed%' OR NAME LIKE '%delete%' OR NAME LIKE '%clear%'
      OR NAME LIKE 'max_%' OR NAME LIKE '%keep%' OR NAME LIKE '%use_stemming%' OR NAME LIKE 'DEFENCE%' OR NAME LIKE 'ONLINE%')
    ORDER BY MODULE_ID, NAME"),
);

$p(
    "AGENTS (ID | module | active | interval | period | last | next | running | name)",
    $q("SELECT ID, MODULE_ID, ACTIVE,
    AGENT_INTERVAL, IS_PERIOD, LAST_EXEC, NEXT_EXEC, RUNNING, LEFT(NAME,110) FROM b_agent ORDER BY ACTIVE DESC, NEXT_EXEC"),
);

$p(
    "IBLOCKS (ID | code | name | version | active | elements | active elements)",
    $q("SELECT b.ID, b.CODE, b.NAME, b.VERSION,
    b.ACTIVE, COUNT(e.ID), SUM(e.ACTIVE='Y') FROM b_iblock b LEFT JOIN b_iblock_element e ON e.IBLOCK_ID=b.ID GROUP BY b.ID ORDER BY b.ID"),
);

$p(
    "SITE TEMPLATES",
    $q(
        "SELECT SITE_ID, CONDITION, SORT, TEMPLATE FROM b_site_template ORDER BY SITE_ID, SORT",
    ),
);
