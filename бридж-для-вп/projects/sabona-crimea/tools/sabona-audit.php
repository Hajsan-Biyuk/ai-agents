<?php
/**
 * Plugin Name: Sabona — аудит скорости (разовый)
 * Description: Только чтение. REST sabona-audit/v1/{env,db,prof,selfdelete} с ключом SEO Agent Bridge; профиль генерации страницы при заголовках X-Seo-Agent-Key + X-Sabona-Prof. После 19.12.2026 не работает.
 */

if (!defined("ABSPATH")) {
    exit();
}

final class Sabona_Audit
{
    const UNTIL = "2026-12-19 23:59:59";
    const OPT = "sabona_audit_prof";
    private static $t = [];
    private static $plugins = [];
    private static $http = [];
    private static $http_start = [];
    private static $last = 0;
    private static $cb = [];
    const TIMED = [
        "init",
        "wp_loaded",
        "wp",
        "template_redirect",
        "wp_enqueue_scripts",
        "wp_head",
        "wp_footer",
        "wp_print_footer_scripts",
    ];

    public static function init()
    {
        if (gmdate("Y-m-d H:i:s") > self::UNTIL) {
            return;
        }
        add_action("rest_api_init", [__CLASS__, "routes"]);
        $key = isset($_SERVER["HTTP_X_SEO_AGENT_KEY"])
            ? (string) $_SERVER["HTTP_X_SEO_AGENT_KEY"]
            : "";
        $stored = (string) get_option("seo_agent_bridge_api_key", "");
        if (
            $key === "" ||
            $stored === "" ||
            empty($_SERVER["HTTP_X_SABONA_PROF"]) ||
            !hash_equals($stored, $key)
        ) {
            return;
        }
        if (!defined("SAVEQUERIES")) {
            define("SAVEQUERIES", true);
        }
        self::$last = microtime(true);
        self::$t["mu"] = self::since();
        add_action("plugin_loaded", function ($file) {
            $now = microtime(true);
            $dir = basename(dirname($file));
            self::$plugins[$dir === "plugins" ? basename($file) : $dir] = round(
                $now - self::$last,
                4,
            );
            self::$last = $now;
        });
        foreach (
            [
                "plugins_loaded",
                "after_setup_theme",
                "init",
                "wp_loaded",
                "wp",
                "template_redirect",
                "wp_head",
                "wp_footer",
            ]
            as $h
        ) {
            add_action(
                $h,
                function () use ($h) {
                    self::$t[$h] = self::since();
                },
                -99999,
            );
        }
        add_filter(
            "pre_http_request",
            function ($pre, $args, $url) {
                self::$http_start[$url] = microtime(true);
                return $pre;
            },
            1,
            3,
        );
        add_action(
            "http_api_debug",
            function ($resp, $ctx, $cls, $args, $url) {
                $s = self::$http_start[$url] ?? microtime(true);
                self::$http[] = [
                    "url" => substr($url, 0, 200),
                    "t" => round(microtime(true) - $s, 3),
                    "err" => is_wp_error($resp)
                        ? $resp->get_error_message()
                        : "",
                ];
            },
            10,
            5,
        );
        add_action("after_setup_theme", [__CLASS__, "wrap"], 99999);
        add_action("shutdown", [__CLASS__, "save"], 99999);
    }

    /** Оборачивает колбэки тяжёлых хуков замером времени (только в профилируемом запросе). */
    public static function wrap()
    {
        global $wp_filter;
        foreach (self::TIMED as $h) {
            if (empty($wp_filter[$h])) {
                continue;
            }
            foreach ($wp_filter[$h]->callbacks as $prio => $cbs) {
                foreach ($cbs as $id => $cb) {
                    $orig = $cb["function"];
                    $name = $h . " " . self::cb_name($orig);
                    $wp_filter[$h]->callbacks[$prio][$id][
                        "function"
                    ] = function (...$args) use ($orig, $name) {
                        $s = microtime(true);
                        $r = call_user_func_array($orig, $args);
                        self::$cb[$name] =
                            (self::$cb[$name] ?? 0) + microtime(true) - $s;
                        return $r;
                    };
                }
            }
        }
    }

    private static function cb_name($f)
    {
        if (is_string($f)) {
            return $f;
        }
        if (is_array($f)) {
            return (is_object($f[0]) ? get_class($f[0]) : $f[0]) . "::" . $f[1];
        }
        try {
            $r = new ReflectionFunction($f);
            return "closure " .
                preg_replace(
                    "#^.*/wp-content/#",
                    "",
                    (string) $r->getFileName(),
                ) .
                ":" .
                $r->getStartLine();
        } catch (Throwable $e) {
            return "closure";
        }
    }

    public static function bench()
    {
        global $wpdb;
        $out = [];
        $s = microtime(true);
        $x = 0;
        for ($i = 0; $i < 3000000; $i++) {
            $x += $i % 7;
        }
        $out["cpu_loop_3m"] = round(microtime(true) - $s, 3);
        $s = microtime(true);
        for ($i = 0; $i < 200000; $i++) {
            md5((string) $i);
        }
        $out["cpu_md5_200k"] = round(microtime(true) - $s, 3);
        $t = [];
        for ($i = 0; $i < 50; $i++) {
            $s = microtime(true);
            $wpdb->get_var("SELECT 1");
            $t[] = (microtime(true) - $s) * 1000;
        }
        sort($t);
        $out["db_select1_ms"] = [
            "min" => round($t[0], 2),
            "median" => round($t[25], 2),
            "max" => round($t[49], 2),
        ];
        $cpus = @file_get_contents("/proc/cpuinfo");
        $out["cpus"] = $cpus ? substr_count($cpus, "processor") : null;
        $out["load"] = function_exists("sys_getloadavg")
            ? sys_getloadavg()
            : null;
        $out["ext"] = [
            "redis" => extension_loaded("redis"),
            "memcached" => extension_loaded("memcached"),
            "apcu" => extension_loaded("apcu") && ini_get("apc.enabled"),
        ];
        return $out;
    }

    private static function since()
    {
        return round(microtime(true) - $_SERVER["REQUEST_TIME_FLOAT"], 4);
    }

    public static function routes()
    {
        if (!class_exists("SEO_Agent_Bridge_Auth")) {
            return;
        }
        foreach (
            ["env", "db", "bench", "sqltest", "prof", "selfdelete"]
            as $a
        ) {
            register_rest_route("sabona-audit/v1", "/" . $a, [
                "methods" => "POST",
                "callback" => [__CLASS__, $a],
                "permission_callback" => [
                    "SEO_Agent_Bridge_Auth",
                    "check_permission",
                ],
            ]);
        }
    }

    public static function save()
    {
        global $wpdb;
        $q = (array) $wpdb->queries;
        $qt = 0;
        $same = [];
        foreach ($q as $x) {
            $qt += $x[1];
            $k = preg_replace("/\d+/", "N", $x[0]);
            $same[$k] = ($same[$k] ?? 0) + 1;
        }
        usort($q, function ($a, $b) {
            return $b[1] <=> $a[1];
        });
        arsort($same);
        $rec = [
            "url" => $_SERVER["REQUEST_URI"] ?? "",
            "total" => self::since(),
            "phases" => self::$t,
            "plugins" => self::$plugins,
            "queries" => count($q),
            "qtime" => round($qt, 4),
            "mem_mb" => round(memory_get_peak_usage(true) / 1048576, 1),
            "http" => self::$http,
            "callbacks" => (function () {
                arsort(self::$cb);
                return array_map(function ($v) {
                    return round($v, 4);
                }, array_slice(self::$cb, 0, 30, true));
            })(),
            "slow_full" => array_values(
                array_map(
                    function ($x) {
                        return [
                            "t" => round($x[1], 3),
                            "sql" => preg_replace("/\s+/", " ", $x[0]),
                        ];
                    },
                    array_filter($q, function ($x) {
                        return $x[1] > 0.3;
                    }),
                ),
            ),
            "top" => array_map(function ($x) {
                return [
                    "t" => round($x[1], 4),
                    "sql" => mb_substr(
                        preg_replace("/\s+/", " ", $x[0]),
                        0,
                        500,
                    ),
                    "caller" => mb_substr($x[2], -400),
                ];
            }, array_slice($q, 0, 25)),
            "repeated" => array_slice(
                array_filter($same, function ($n) {
                    return $n > 3;
                }),
                0,
                25,
                true,
            ),
        ];
        $all = (array) get_option(self::OPT, []);
        $all[] = $rec;
        update_option(self::OPT, array_slice($all, -20), false);
    }

    public static function env()
    {
        global $wpdb;
        $op = function_exists("opcache_get_status")
            ? @opcache_get_status(false)
            : false;
        $wpsc = [];
        foreach (
            [
                "cache_enabled",
                "super_cache_enabled",
                "wp_cache_mod_rewrite",
                "wp_cache_not_logged_in",
                "cache_max_time",
                "wp_cache_preload_on",
                "wp_cache_preload_interval",
                "cache_rejected_uri",
                "cache_rejected_user_agent",
                "wp_cache_mobile_enabled",
                "wp_super_cache_comments",
                "cache_path",
                "wp_cache_no_cache_for_get",
                "cache_compression",
                "wp_cache_refresh_single_only",
                "wp_supercache_cache_list",
                "cache_scheduled_time",
                "cache_schedule_type",
                "cache_time_interval",
                "wp_cache_make_known_anon",
            ]
            as $g
        ) {
            $wpsc[$g] = $GLOBALS[$g] ?? null;
        }
        $cached = null;
        if (
            !empty($GLOBALS["cache_path"]) &&
            is_dir($GLOBALS["cache_path"] . "supercache")
        ) {
            $cached = ["html" => 0, "bytes" => 0, "newest" => 0];
            $it = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator(
                    $GLOBALS["cache_path"] . "supercache",
                    FilesystemIterator::SKIP_DOTS,
                ),
            );
            foreach ($it as $f) {
                if (substr($f->getFilename(), -5) === ".html") {
                    $cached["html"]++;
                    $cached["bytes"] += $f->getSize();
                    $cached["newest"] = max($cached["newest"], $f->getMTime());
                }
            }
            $cached["newest"] = $cached["newest"]
                ? gmdate("Y-m-d H:i:s", $cached["newest"])
                : "";
        }
        $adv = WP_CONTENT_DIR . "/advanced-cache.php";
        $log = WP_CONTENT_DIR . "/debug.log";
        return [
            "php" => PHP_VERSION,
            "sapi" => PHP_SAPI,
            "memory_limit" => ini_get("memory_limit"),
            "wp_memory_limit" => WP_MEMORY_LIMIT,
            "max_execution_time" => ini_get("max_execution_time"),
            "opcache" => $op
                ? [
                    "enabled" => $op["opcache_enabled"],
                    "mem_used_mb" => round(
                        $op["memory_usage"]["used_memory"] / 1048576,
                    ),
                    "mem_free_mb" => round(
                        $op["memory_usage"]["free_memory"] / 1048576,
                    ),
                    "hit_rate" => round(
                        $op["opcache_statistics"]["opcache_hit_rate"],
                        1,
                    ),
                    "scripts" =>
                        $op["opcache_statistics"]["num_cached_scripts"],
                    "oom_restarts" => $op["opcache_statistics"]["oom_restarts"],
                ]
                : "нет",
            "ext_object_cache" => wp_using_ext_object_cache(),
            "object_cache_dropin" => file_exists(
                WP_CONTENT_DIR . "/object-cache.php",
            ),
            "WP_CACHE" => defined("WP_CACHE") ? WP_CACHE : null,
            "advanced_cache" => file_exists($adv)
                ? substr(
                    preg_replace("/\s+/", " ", file_get_contents($adv)),
                    0,
                    300,
                )
                : "нет файла",
            "wpsc" => $wpsc,
            "supercache_files" => $cached,
            "DISABLE_WP_CRON" => defined("DISABLE_WP_CRON")
                ? DISABLE_WP_CRON
                : null,
            "WP_DEBUG" => WP_DEBUG,
            "WP_DEBUG_LOG" => defined("WP_DEBUG_LOG") ? WP_DEBUG_LOG : null,
            "debug_log_mb" => file_exists($log)
                ? round(filesize($log) / 1048576, 1)
                : null,
            "server" => $_SERVER["SERVER_SOFTWARE"] ?? "",
            "load" => function_exists("sys_getloadavg")
                ? sys_getloadavg()
                : null,
            "mysql" => $wpdb->db_server_info(),
            "wc" => defined("WC_VERSION") ? WC_VERSION : null,
            "time" => current_time("mysql"),
        ];
    }

    public static function db()
    {
        global $wpdb;
        $p = $wpdb->prefix;
        $out = [];
        $out["tables"] = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT TABLE_NAME n, ENGINE e, TABLE_ROWS r, ROUND(DATA_LENGTH/1048576,1) data_mb, ROUND(INDEX_LENGTH/1048576,1) idx_mb FROM information_schema.TABLES WHERE TABLE_SCHEMA=%s ORDER BY DATA_LENGTH+INDEX_LENGTH DESC LIMIT 30",
                DB_NAME,
            ),
            ARRAY_A,
        );
        $auto = "autoload IN ('yes','on','auto-on','auto')";
        $out["autoload_kb"] = (int) $wpdb->get_var(
            "SELECT ROUND(SUM(LENGTH(option_value))/1024) FROM {$p}options WHERE $auto",
        );
        $out["autoload_count"] = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$p}options WHERE $auto",
        );
        $out["autoload_top"] = $wpdb->get_results(
            "SELECT option_name n, ROUND(LENGTH(option_value)/1024) kb FROM {$p}options WHERE $auto ORDER BY LENGTH(option_value) DESC LIMIT 25",
            ARRAY_A,
        );
        $out["transients"] = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$p}options WHERE option_name LIKE '\\_transient\\_%' OR option_name LIKE '\\_site\\_transient\\_%'",
        );
        $out["transients_expired"] = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$p}options WHERE option_name LIKE '\\_transient\\_timeout\\_%' AND option_value < %d",
                time(),
            ),
        );
        $out["posts"] = $wpdb->get_results(
            "SELECT post_type t, post_status s, COUNT(*) c FROM {$p}posts GROUP BY post_type, post_status ORDER BY c DESC LIMIT 40",
            ARRAY_A,
        );
        $out["postmeta"] = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$p}postmeta",
        );
        $out["postmeta_top_keys"] = $wpdb->get_results(
            "SELECT meta_key k, COUNT(*) c FROM {$p}postmeta GROUP BY meta_key ORDER BY c DESC LIMIT 20",
            ARRAY_A,
        );
        $as = $p . "actionscheduler_actions";
        if (
            $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $as)) === $as
        ) {
            $out["as_status"] = $wpdb->get_results(
                "SELECT status, COUNT(*) c FROM $as GROUP BY status",
                ARRAY_A,
            );
            $out["as_pending_hooks"] = $wpdb->get_results(
                "SELECT hook, COUNT(*) c, MIN(scheduled_date_gmt) first FROM $as WHERE status='pending' GROUP BY hook ORDER BY c DESC LIMIT 20",
                ARRAY_A,
            );
            $out["as_pastdue"] = (int) $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT COUNT(*) FROM $as WHERE status='pending' AND scheduled_date_gmt < %s",
                    gmdate("Y-m-d H:i:s", time() - 600),
                ),
            );
            $out["as_failed_hooks"] = $wpdb->get_results(
                "SELECT hook, COUNT(*) c, MAX(last_attempt_gmt) last FROM $as WHERE status='failed' GROUP BY hook ORDER BY c DESC LIMIT 10",
                ARRAY_A,
            );
            $out["as_complete_24h"] = (int) $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT COUNT(*) FROM $as WHERE status='complete' AND last_attempt_gmt > %s",
                    gmdate("Y-m-d H:i:s", time() - 86400),
                ),
            );
        }
        $cron = _get_cron_array();
        $now = time();
        $over = [];
        $n = 0;
        foreach ((array) $cron as $ts => $hooks) {
            foreach ((array) $hooks as $h => $ev) {
                $n += count($ev);
                if ($ts < $now - 300) {
                    $over[] = $h . " @" . gmdate("Y-m-d H:i", $ts);
                }
            }
        }
        $out["cron_events"] = $n;
        $out["cron_overdue"] = array_slice($over, 0, 30);
        $out["doing_cron"] = get_transient("doing_cron");
        $out["mysql_vars"] = $wpdb->get_results(
            "SHOW VARIABLES WHERE Variable_name IN ('innodb_buffer_pool_size','max_connections','version','query_cache_size','long_query_time','slow_query_log','tmp_table_size','wait_timeout')",
            ARRAY_A,
        );
        return $out;
    }

    /** Повторяет последний медленный запрос поиска (из своих замеров, не из запроса) в вариантах. */
    public static function sqltest()
    {
        global $wpdb;
        $sql = "";
        foreach (array_reverse((array) get_option(self::OPT, [])) as $rec) {
            foreach ((array) ($rec["slow_full"] ?? []) as $q) {
                if (
                    strpos($q["sql"], "relevance") !== false &&
                    preg_match("/^\s*SELECT\s/i", $q["sql"])
                ) {
                    $sql = $q["sql"];
                    break 2;
                }
            }
        }
        if ($sql === "") {
            return ["error" => "нет записанного запроса поиска"];
        }
        $meta = "WHERE (( {$wpdb->postmeta}.meta_value LIKE";
        $variants = [
            "as_is" => $sql,
            "cf_only_sku" => str_replace(
                $meta,
                "WHERE {$wpdb->postmeta}.meta_key IN ('артикул','_sku') AND (( {$wpdb->postmeta}.meta_value LIKE",
                $sql,
            ),
            "no_cf" => preg_replace(
                "/ OR \( EXISTS \(SELECT 1 FROM {$wpdb->postmeta} .*?wp_posts\.ID = {$wpdb->postmeta}\.post_id\) \)/",
                "",
                $sql,
            ),
        ];
        $variants["cf_only_sku_no_content"] = str_replace(
            [
                "OR ( {$wpdb->posts}.post_content LIKE",
                "OR ( {$wpdb->posts}.post_excerpt LIKE",
            ],
            [
                "OR ( 0 AND {$wpdb->posts}.post_content LIKE",
                "OR ( 0 AND {$wpdb->posts}.post_excerpt LIKE",
            ],
            $variants["cf_only_sku"],
        );
        $variants = ["as_is" => $sql, "no_cf" => $variants["no_cf"]];
        $variants["cf_in_sku"] = preg_replace_callback(
            "/\( EXISTS \(SELECT 1 FROM {$wpdb->postmeta} WHERE \(\( {$wpdb->postmeta}\.meta_value LIKE ('[^']*') \)\) AND {$wpdb->posts}\.ID = {$wpdb->postmeta}\.post_id\) \)/",
            function ($m) use ($wpdb) {
                return "( {$wpdb->posts}.ID IN (SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key IN ('артикул','_sku') AND meta_value LIKE {$m[1]}) )";
            },
            $sql,
        );
        $plain = "{$wpdb->posts}.post_title";
        $variants["cf_in_sku_no_replace"] = preg_replace(
            "/REPLACE\(REPLACE\(REPLACE\(REPLACE\(REPLACE\(" .
                preg_quote($plain, "/") .
                ",' ',''\),'-',''\),'–',''\),'\(',''\),'\)',''\)/u",
            $plain,
            $variants["cf_in_sku"],
        );
        $out = [];
        foreach ($variants as $k => $q) {
            $s = microtime(true);
            $rows = $wpdb->get_results($q, ARRAY_A);
            $out[$k] = [
                "t" => round(microtime(true) - $s, 3),
                "rows" => is_array($rows) ? count($rows) : null,
                "changed" => $q !== $sql,
                "err" => $wpdb->last_error,
            ];
        }
        $conn = [];
        if (class_exists("Redis")) {
            try {
                $r = new Redis();
                $conn["redis_127"] = @$r->connect("127.0.0.1", 6379, 0.5);
            } catch (Throwable $e) {
                $conn["redis_127"] = $e->getMessage();
            }
        }
        if (class_exists("Memcached")) {
            $m = new Memcached();
            $m->addServer("127.0.0.1", 11211);
            $conn["memcached_127"] = $m->getVersion();
        }
        $out["conn"] = $conn;
        return $out;
    }

    public static function prof()
    {
        return get_option(self::OPT, []);
    }

    public static function selfdelete()
    {
        delete_option(self::OPT);
        return [
            "deleted" => @unlink(__FILE__),
            "file" => file_exists(__FILE__),
        ];
    }
}

Sabona_Audit::init();
