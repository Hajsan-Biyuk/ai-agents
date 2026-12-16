<?php
// Профиль сборки страницы (только чтение): время ядра, компоненты, SQL. ?page=/ — какая страница (index.php в папке).
// Статистика и агенты в этом замере выключены (NO_KEEP_STATISTIC, NO_AGENT_CHECK из run_php_once).
global $APPLICATION, $DB;
$GLOBALS["kwT0"] = microtime(true);
$GLOBALS["kwProlog"] = $GLOBALS["kwT0"] - $_SERVER["REQUEST_TIME_FLOAT"];
$conn = \Bitrix\Main\Application::getConnection();

// Журнал SECURITY_REDIRECT: что это за записи
$rows = $conn
    ->query(
        "SELECT LEFT(REQUEST_URI,90) U, LEFT(DESCRIPTION,120) D, COUNT(*) N FROM b_event_log
    WHERE AUDIT_TYPE_ID='SECURITY_REDIRECT' AND TIMESTAMP_X > NOW() - INTERVAL 1 DAY GROUP BY U, D ORDER BY N DESC LIMIT 12",
    )
    ->fetchAll();
$GLOBALS["kwRedirect"] = $rows;
$GLOBALS["kwRedirectUA"] = $conn
    ->query(
        "SELECT LEFT(USER_AGENT,80) A, COUNT(*) N FROM b_event_log
    WHERE AUDIT_TYPE_ID='SECURITY_REDIRECT' AND TIMESTAMP_X > NOW() - INTERVAL 1 DAY GROUP BY A ORDER BY N DESC LIMIT 6",
    )
    ->fetchAll();
$GLOBALS["kwFuser"] = $conn
    ->query(
        "SELECT DATE(DATE_INSERT) D, COUNT(*) N FROM b_sale_fuser
    WHERE DATE_INSERT > NOW() - INTERVAL 5 DAY GROUP BY D ORDER BY D",
    )
    ->fetchAll();

$GLOBALS["kwT0"] = microtime(true); // отсчёт страницы — после диагностических запросов выше
$APPLICATION->ShowIncludeStat = true;
$DB->ShowSqlStat = true;
$tracker = $conn->startTracker(true);
$GLOBALS["kwTracker"] = $tracker;

register_shutdown_function(function () {
    try {
        global $APPLICATION;
        $t = $GLOBALS["kwTracker"];
        $o = "\n@@KWPROF@@\n";
        $o .= sprintf(
            "prolog=%.3fs page=%.3fs sql=%d sqltime=%.3fs\n",
            $GLOBALS["kwProlog"],
            microtime(true) - $GLOBALS["kwT0"],
            count($t->getQueries()),
            $t->getTime(),
        );
        foreach ((array) ($GLOBALS["kwMarks"] ?? []) as $k => $v) {
            $o .= sprintf("mark %-22s %.3fs\n", $k, $v - $GLOBALS["kwT0"]);
        }
        $o .= "-- components (time | queries | query time | cache | path)\n";
        foreach ((array) $APPLICATION->arIncludeDebug as $d) {
            $o .= is_array($d)
                ? sprintf(
                    "%.3f | %s | %.3f | %s | %s\n",
                    $d["TIME"] ?? 0,
                    $d["QUERY_COUNT"] ?? "?",
                    $d["QUERY_TIME"] ?? 0,
                    ($d["CACHE_TYPE"] ?? "") . " " . ($d["CACHE_SIZE"] ?? ""),
                    $d["REL_PATH"] ?? ($d["PATH"] ?? ""),
                )
                : mb_substr(trim(strip_tags((string) $d)), 0, 200) . "\n";
        }
        $qs = $t->getQueries();
        $g = [];
        foreach ($qs as $x) {
            $k = mb_substr(
                preg_replace(
                    ["/\s+/", "/'[^']*'/", "/\b\d+\b/"],
                    [" ", "'?'", "N"],
                    $x->getSql(),
                ),
                0,
                160,
            );
            $g[$k] = [($g[$k][0] ?? 0) + 1, ($g[$k][1] ?? 0) + $x->getTime()];
        }
        uasort($g, fn($a, $b) => $b[1] <=> $a[1]);
        $o .= "-- SQL groups by time (count | sec | sql)\n";
        foreach (array_slice($g, 0, 25, true) as $k => $v) {
            $o .= sprintf("%d | %.4f | %s\n", $v[0], $v[1], $k);
        }
        usort($qs, fn($a, $b) => $b->getTime() <=> $a->getTime());
        $o .= "-- slowest SQL\n";
        foreach (array_slice($qs, 0, 8) as $x) {
            $o .= sprintf(
                "%.4f | %s\n",
                $x->getTime(),
                mb_substr(preg_replace("/\s+/", " ", $x->getSql()), 0, 400),
            );
        }
        $o .= "-- SECURITY_REDIRECT last 24h (uri | descr | n)\n";
        foreach ($GLOBALS["kwRedirect"] as $r) {
            $o .= implode(" | ", $r) . "\n";
        }
        foreach ($GLOBALS["kwRedirectUA"] as $r) {
            $o .= "UA " . implode(" | ", $r) . "\n";
        }
        $o .= "-- fuser per day\n";
        foreach ($GLOBALS["kwFuser"] as $r) {
            $o .= implode(" | ", array_map("strval", $r)) . "\n";
        }
    } catch (\Throwable $e) {
        $o = ($o ?? "") . "\nERR " . $e->getMessage() . " @" . $e->getLine();
    }
    $f = sys_get_temp_dir() . "/kwprof_d41c.txt";
    file_put_contents($f, $o);
    chmod($f, 0600);
});

$em = \Bitrix\Main\EventManager::getInstance();
$mk = function ($k) {
    return function (&$c = null) use ($k) {
        $GLOBALS["kwMarks"][$k] = microtime(true);
    };
};
foreach (
    [
        ["OnProlog", "prolog_handlers_start", 1],
        ["OnProlog", "prolog_handlers_end", 100000],
        ["OnEpilog", "epilog_start", 1],
        ["OnEpilog", "epilog_end", 100000],
        ["OnEndBufferContent", "endbuffer_start", 1],
        ["OnEndBufferContent", "endbuffer_end", 100000],
        ["OnAfterEpilog", "afterepilog_start", 1],
        ["OnAfterEpilog", "afterepilog_end", 100000],
    ]
    as [$ev, $k, $sort]
) {
    $em->addEventHandler("main", $ev, $mk($k), false, $sort);
}
$page = $_GET["page"] ?? "/";
include $_SERVER["DOCUMENT_ROOT"] . rtrim($page, "/") . "/index.php";
