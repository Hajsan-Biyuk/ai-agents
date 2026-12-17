<?php
// Аудит pksmarket.ru — безопасность, только чтение: модули, админы, опции защиты, корень, свежие и лишние файлы (содержимое смотрим локально).
use Bitrix\Main\Application;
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
        echo implode(" | ", array_map(fn($v) => mb_substr((string) $v, 0, 140), $r)) . "\n";
    }
};
$root = rtrim($_SERVER["DOCUMENT_ROOT"], "/");

$p("MODULES (id | version | date)", $q("SELECT ID, DATE_ACTIVE FROM b_module ORDER BY ID"));
foreach (\Bitrix\Main\ModuleManager::getInstalledModules() as $id => $m) {
    echo $id . "=" . \Bitrix\Main\ModuleManager::getVersion($id) . "; ";
}
echo "\n";
$p("SITE TEMPLATES", $q("SELECT SITE_ID, `CONDITION`, SORT, TEMPLATE FROM b_site_template ORDER BY SITE_ID, SORT"));
$p("SITES", $q("SELECT LID, ACTIVE, DEF, SERVER_NAME, DIR, DOMAIN_LIMITED, EMAIL FROM b_lang"));
$p("SITE DOMAINS", $q("SELECT LID, DOMAIN FROM b_lang_domain"));

echo "\n== UPDATE / LICENSE\n";
foreach (["update_system_update", "update_system_check", "update_autocheck", "update_site", "update_site_ns", "update_is_gzip_installed", "admin_passwordh", "server_uniq_id"] as $k) {
    $v = Option::get("main", $k, "(def)");
    echo $k . "=" . ($k === "admin_passwordh" || $k === "server_uniq_id" ? "[" . strlen($v) . " chars]" : mb_substr($v, 0, 80)) . "\n";
}
echo "edition=" . (defined("LICENSE_KEY") ? "LICENSE_KEY defined" : "") . " DEMO=" . (defined("DEMO") ? DEMO : "—") . "\n";

$p("ADMINS group 1 (id | login | active | last login | blocked | pass changed)", $q("SELECT u.ID, u.LOGIN, u.ACTIVE, u.LAST_LOGIN,
    u.BLOCKED, u.PASSWORD_EXPIRED, LEFT(u.TIMESTAMP_X,10) FROM b_user u JOIN b_user_group g ON g.USER_ID=u.ID AND g.GROUP_ID=1
    ORDER BY u.LAST_LOGIN DESC"));
$p("GROUPS (id | name | active | users | security policy)", $q("SELECT gr.ID, gr.NAME, gr.ACTIVE, COUNT(ug.USER_ID),
    LEFT(gr.SECURITY_POLICY,120) FROM b_group gr LEFT JOIN b_user_group ug ON ug.GROUP_ID=gr.ID GROUP BY gr.ID ORDER BY gr.ID"));
$p("USERS (all | active | logged 90d | registered 30d)", $q("SELECT COUNT(*), SUM(ACTIVE='Y'), SUM(LAST_LOGIN > NOW()-INTERVAL 90 DAY),
    SUM(DATE_REGISTER > NOW()-INTERVAL 30 DAY) FROM b_user"));
$p("Users with admin-panel module rights (group | module | right)", $q("SELECT GROUP_ID, MODULE_ID, G_ACCESS FROM b_group_right
    WHERE G_ACCESS >= 'R' AND GROUP_ID NOT IN (1) ORDER BY GROUP_ID, MODULE_ID LIMIT 60"));
$p("Group policy main", $q("SELECT NAME, LEFT(VALUE,100) FROM b_option WHERE MODULE_ID='main' AND (NAME LIKE 'new_user%' OR NAME LIKE '%captcha%'
    OR NAME LIKE 'store_password' OR NAME LIKE 'allow_%' OR NAME LIKE 'use_digest%' OR NAME LIKE 'inactive_users_block_days'
    OR NAME LIKE 'auth_comp%' OR NAME LIKE 'session_%' OR NAME LIKE 'use_encrypted_auth' OR NAME LIKE 'secure_logout' OR NAME LIKE 'auth_%')"));
$p("SECURITY options", $q("SELECT NAME, LEFT(VALUE,100) FROM b_option WHERE MODULE_ID='security' ORDER BY NAME"));
$p("SECURITY: filter log 7d (type | count)", $q("SELECT AUDIT_TYPE_ID, COUNT(*) FROM b_event_log WHERE TIMESTAMP_X > NOW()-INTERVAL 7 DAY
    GROUP BY AUDIT_TYPE_ID ORDER BY 2 DESC LIMIT 20"));
$p("SECURITY: IP rules", $q("SELECT ID, ACTIVE, RULE_TYPE, NAME, SITE_ID FROM b_sec_iprule LIMIT 20"));
$p("SECURITY: OTP users", $q("SELECT COUNT(*), SUM(ACTIVE='Y') FROM b_sec_user"));
$p("Event handlers from non-bitrix code (module | event | class/file)", $q("SELECT FROM_MODULE_ID, MESSAGE_ID, TO_CLASS, TO_METHOD, LEFT(TO_PATH,80)
    FROM b_module_to_module WHERE TO_PATH <> '' OR TO_CLASS NOT LIKE 'C%' AND TO_CLASS NOT LIKE '\\\\Bitrix%' AND TO_CLASS NOT LIKE 'Bitrix%' LIMIT 40"));

echo "\n== ROOT (name | size | mtime)\n";
foreach (scandir($root) as $f) {
    if ($f === "." || $f === "..") continue;
    $full = "$root/$f";
    printf("%s%s | %s | %s\n", $f, is_dir($full) ? "/" : "", is_dir($full) ? "-" : filesize($full), date("Y-m-d", filemtime($full)));
}
echo "\n== /bitrix/backup\n";
foreach (glob("$root/bitrix/backup/*") ?: [] as $f) printf("%s | %.1fMB | %s\n", basename($f), filesize($f) / 1048576, date("Y-m-d", filemtime($f)));
echo "\n== /bitrix/php_interface\n";
foreach (glob("$root/bitrix/php_interface/*") ?: [] as $f) printf("%s | %s | %s\n", basename($f), is_dir($f) ? "dir" : filesize($f), date("Y-m-d", filemtime($f)));
echo "\n== /local/php_interface\n";
foreach (glob("$root/local/php_interface/*") ?: [] as $f) printf("%s | %s | %s\n", basename($f), is_dir($f) ? "dir" : filesize($f), date("Y-m-d", filemtime($f)));
echo "\n== dbconn.php constants (no secrets)\n";
foreach (file("$root/bitrix/php_interface/dbconn.php") as $l) {
    if (preg_match('/define\s*\(\s*["\'](\w+)/', $l, $m) && !preg_match('/PASS|LOGIN|KEY|SECRET/i', $m[1])) echo trim($l) . "\n";
}
echo "\n== .htaccess root\n" . @file_get_contents("$root/.htaccess");
echo "\n== robots.txt (file)\n" . (is_file("$root/robots.txt") ? file_get_contents("$root/robots.txt") : "нет файла");

// Сканирование: php в upload, свежие php, подозрительные конструкции
$skip = "#^/(bitrix/(cache|managed_cache|stack_cache|html_pages|modules|tmp|updates|backup)|upload/(resize_cache|tmp)|\.git|node_modules)/#";
$it = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
    function ($f) use ($root, $skip) { return !preg_match($skip, substr($f->getPathname(), strlen($root)) . ($f->isDir() ? "/" : "")); }
));
$n = 0; $recent = []; $sus = []; $uploadPhp = []; $big = [];
$t0 = microtime(true);
foreach ($it as $f) {
    $rel = substr($f->getPathname(), strlen($root));
    $n++;
    $ext = strtolower($f->getExtension());
    if (in_array($ext, ["sql", "gz", "zip", "tar", "rar", "7z", "bak", "old", "log", "dump", "env"]) || preg_match('/\.(php|sql)\.(bak|old|save|orig|\d+)$|~$/i', $rel)) {
        if (strpos($rel, "/upload/iblock/") !== 0) $big[] = sprintf("%s | %.1fMB | %s", $rel, $f->getSize() / 1048576, date("Y-m-d", $f->getMTime()));
    }
    if (!in_array($ext, ["php", "phtml", "php5", "php7", "phar", "inc", "js"])) continue;
    if ($ext !== "js" && strpos($rel, "/upload/") === 0) $uploadPhp[] = $rel . " | " . date("Y-m-d", $f->getMTime());
    if ($ext !== "js" && $f->getMTime() > time() - 45 * 86400) $recent[] = date("Y-m-d H:i", $f->getMTime()) . " | " . $rel;
    if ($f->getSize() < 3000000) {
        $s = file_get_contents($f->getPathname());
    }
}
printf("\n== SCAN files=%d time=%.1fs\n", $n, microtime(true) - $t0);
echo "-- php in /upload (" . count($uploadPhp) . ")\n" . implode("\n", array_slice($uploadPhp, 0, 40)) . "\n";
rsort($recent);
echo "-- php changed last 45d (" . count($recent) . ")\n" . implode("\n", array_slice($recent, 0, 80)) . "\n";
echo "-- archives/dumps/logs/backups (" . count($big) . ")\n" . implode("\n", array_slice($big, 0, 80)) . "\n";
