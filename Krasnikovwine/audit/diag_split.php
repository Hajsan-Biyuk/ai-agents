<?php
// Где время вне компонентов: правило бакалеи, шапка, подвал (только чтение, страница /about/ без контента).
global $APPLICATION, $DB;
$GLOBALS["kwS"] = ["t0" => microtime(true)];
$t = microtime(true);
$x = CUrlRewriter::GetList(["CONDITION" => "#^/bakaleya/#"]);
$GLOBALS["kwS"]["urlrewrite_getlist"] = microtime(true) - $t;
$GLOBALS["kwS"]["urlrewrite_found"] = is_array($x) ? count($x) : -1;
$GLOBALS["kwS"]["urlrewrite_mtime"] = date(
    "d.m.Y H:i:s",
    (int) @filemtime($_SERVER["DOCUMENT_ROOT"] . "/urlrewrite.php"),
);
$t = microtime(true);
CJSCore::Init(["fx"]);
$GLOBALS["kwS"]["cjscore_fx"] = microtime(true) - $t;
$APPLICATION->ShowIncludeStat = true;

register_shutdown_function(function () {
    $S = $GLOBALS["kwS"];
    $S["footer_to_end"] = microtime(true) - ($S["t_after_header"] ?? $S["t0"]);
    $o = "";
    foreach ($S as $k => $v) {
        $o .= sprintf(
            "%-22s %s\n",
            $k,
            is_float($v) ? sprintf("%.3f", $v) : $v,
        );
    }
    foreach ((array) $GLOBALS["APPLICATION"]->arIncludeDebug as $d) {
        if (is_array($d) && ($d["TIME"] ?? 0) > 0.002) {
            $o .= sprintf("  comp %.3f %s\n", $d["TIME"], $d["REL_PATH"] ?? "");
        }
    }
    $f = sys_get_temp_dir() . "/kwprof_d41c.txt";
    file_put_contents($f, $o);
    chmod($f, 0600);
});

$t = microtime(true);
require $_SERVER["DOCUMENT_ROOT"] . "/bitrix/header.php";
$GLOBALS["kwS"]["header"] = microtime(true) - $t;
$GLOBALS["kwS"]["t_after_header"] = microtime(true);
echo "<p>audit</p>";
require $_SERVER["DOCUMENT_ROOT"] . "/bitrix/footer.php";
