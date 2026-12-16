<?php
// Обработчики событий страницы и их стоимость (только чтение): HTML главной прогоняем через каждый OnEndBufferContent на копии.
use Bitrix\Main\EventManager;

$em = EventManager::getInstance();
$name = function ($h) {
    $cb = $h["CALLBACK"] ?? null;
    if (is_array($cb)) {
        return (is_object($cb[0]) ? get_class($cb[0]) : $cb[0]) . "::" . $cb[1];
    }
    if (is_string($cb) && $cb !== "") {
        return $cb;
    }
    return ($h["TO_CLASS"] ?? "") .
        "::" .
        ($h["TO_METHOD"] ?? "") .
        " [" .
        ($h["TO_MODULE_ID"] ?? "") .
        "] " .
        ($h["TO_PATH"] ?? "");
};
foreach (
    [
        "OnPageStart",
        "OnBeforeProlog",
        "OnProlog",
        "OnEpilog",
        "OnAfterEpilog",
        "OnBeforeEndBufferContent",
        "OnEndBufferContent",
        "OnBeforeRestartBuffer",
        "OnBeforeLocalRedirect",
        "OnFileSave",
        "OnGetFileSRC",
        "OnBeforeResizeImage",
        "OnAfterResizeImage",
    ]
    as $ev
) {
    $hs = $em->findEventHandlers("main", $ev);
    echo "== main:$ev (" . count($hs) . ")\n";
    foreach ($hs as $h) {
        echo "  " . $name($h) . "\n";
    }
}

$html = file_get_contents("https://krasnikovwine.ru/?kw_audit=" . mt_rand());
echo "\n== OnEndBufferContent cost on home HTML (" .
    strlen($html) .
    " bytes)\n";
foreach ($em->findEventHandlers("main", "OnEndBufferContent") as $h) {
    $copy = $html;
    $t = microtime(true);
    try {
        ExecuteModuleEventEx($h, [&$copy]);
        $err = "";
    } catch (\Throwable $e) {
        $err = " ERR " . $e->getMessage();
    }
    printf(
        "  %.3fs  %s  delta=%d%s\n",
        microtime(true) - $t,
        $name($h),
        strlen($copy) - strlen($html),
        $err,
    );
}

$c = \Bitrix\Main\Application::getConnection();
echo "\n== stat_day last 8 (date | hits | hosts | guests | new guests | sessions | events)\n";
foreach (
    $c
        ->query(
            "SELECT DATE_STAT, HITS, C_HOSTS, GUESTS, NEW_GUESTS, SESSIONS, C_EVENTS FROM b_stat_day ORDER BY DATE_STAT DESC LIMIT 8",
        )
        ->fetchAll()
    as $r
) {
    echo "  " . implode(" | ", array_map("strval", $r)) . "\n";
}
echo "\n== b_stat_searcher hits last day (top)\n";
try {
    foreach (
        $c
            ->query(
                'SELECT s.NAME, SUM(d.TOTAL_HITS) H FROM b_stat_searcher_day d JOIN b_stat_searcher s ON s.ID=d.SEARCHER_ID
        WHERE d.DATE_STAT >= CURDATE() - INTERVAL 1 DAY GROUP BY s.NAME ORDER BY H DESC LIMIT 10',
            )
            ->fetchAll()
        as $r
    ) {
        echo "  " . implode(" | ", array_map("strval", $r)) . "\n";
    }
} catch (\Throwable $e) {
    echo $e->getMessage() . "\n";
}

$init = $_SERVER["DOCUMENT_ROOT"] . "/bitrix/php_interface/init.php";
echo "\n== init.php " .
    filesize($init) .
    " bytes, included files after prolog: " .
    count(get_included_files()) .
    "\n";
echo "== webpconvert options\n";
foreach (
    $c
        ->query(
            "SELECT MODULE_ID, NAME, LEFT(VALUE,80) V FROM b_option WHERE MODULE_ID IN ('inetsys.webpconvert','dev2fun.imagecompress') ORDER BY MODULE_ID, NAME",
        )
        ->fetchAll()
    as $r
) {
    echo "  " . implode(" | ", $r) . "\n";
}
