<?php
// разовый, только чтение: где на kub1000.ru адрес Воронцовой и какие письма уходят в общую копию (main/all_bcc).
// ключ __KEY__ подставляет run_once.py, файл на сервере живёт секунды.
define("NO_KEEP_STATISTIC", true);
define("NOT_CHECK_PERMISSIONS", true);
if (!hash_equals("__KEY__", (string) ($_GET["k"] ?? ""))) {
    http_response_code(404);
    exit();
}
require $_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php";
header("Content-Type: text/plain; charset=utf-8");
global $DB;
const NEEDLE = "vorontsova";

echo "all_bcc s1/общая: '", \Bitrix\Main\Config\Option::get("main", "all_bcc"), "'\n\n";

echo "== b_option с адресом\n";
$q = $DB->Query("SELECT MODULE_ID, NAME, SITE_ID FROM b_option WHERE VALUE LIKE '%" . NEEDLE . "%'");
while ($r = $q->Fetch()) {
    echo "OPT\t{$r["MODULE_ID"]}\t{$r["NAME"]}\t{$r["SITE_ID"]}\n";
}

echo "\n== почтовые шаблоны с адресом\n";
$q = $DB->Query("SELECT ID, EVENT_NAME, ACTIVE FROM b_event_message WHERE CONCAT_WS(' ', EMAIL_FROM, EMAIL_TO, CC, BCC, REPLY_TO, IN_REPLY_TO, FIELD1_VALUE, FIELD2_VALUE) LIKE '%" . NEEDLE . "%'");
while ($r = $q->Fetch()) {
    echo "TPL\t{$r["ID"]}\t{$r["EVENT_NAME"]}\t{$r["ACTIVE"]}\n";
}

echo "\n== события почты за 120 дней (DUPLICATE=Y — уходят и в all_bcc)\n";
$q = $DB->Query("SELECT EVENT_NAME, DUPLICATE, COUNT(*) C, MAX(DATE_INSERT) LAST FROM b_event WHERE DATE_INSERT > NOW() - INTERVAL 120 DAY GROUP BY EVENT_NAME, DUPLICATE ORDER BY C DESC");
while ($r = $q->Fetch()) {
    echo "EV\t{$r["EVENT_NAME"]}\tdup={$r["DUPLICATE"]}\t{$r["C"]}\tпоследнее {$r["LAST"]}\n";
}

echo "\n== код сайта с адресом (local, php_interface, шаблоны; без кеша)\n";
$root = $_SERVER["DOCUMENT_ROOT"];
foreach (["/local", "/bitrix/php_interface", "/bitrix/templates"] as $dir) {
    if (!is_dir($root . $dir)) {
        continue;
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . $dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if ($f->isFile() && preg_match('/\.(php|js|html?)$/', $f->getFilename()) && $f->getSize() < 2000000 && stripos(file_get_contents($f->getPathname()), NEEDLE) !== false) {
            echo "FILE\t", substr($f->getPathname(), strlen($root)), "\n";
        }
    }
}
