<?php
// Аудит pksmarket.ru — защита статистики от активности, модули безопасности, admin newadmin. Только чтение.
use Bitrix\Main\Application;
use Bitrix\Main\Config\Option;

$c = Application::getConnection();
echo "== STATISTIC_ACTIVITY_EXCEEDING (date | fields without email)\n";
foreach ($c->query("SELECT DATE_INSERT, C_FIELDS FROM b_event WHERE EVENT_NAME='STATISTIC_ACTIVITY_EXCEEDING' ORDER BY ID DESC LIMIT 40")->fetchAll() as $r) {
    $f = unserialize($r["C_FIELDS"], ["allowed_classes" => false]) ?: [];
    unset($f["EMAIL_TO"], $f["DEFAULT_EMAIL_FROM"], $f["SITE_NAME"], $f["SERVER_NAME"]);
    echo $r["DATE_INSERT"] . " | " . mb_substr(json_encode($f, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 0, 400) . "\n";
}
echo "\n== statistic options (all)\n";
foreach ($c->query("SELECT NAME, LEFT(VALUE,80) V FROM b_option WHERE MODULE_ID='statistic'")->fetchAll() as $r) echo $r["NAME"] . "=" . $r["V"] . "\n";
if (CModule::IncludeModule("statistic")) {
    foreach (["DEFENCE_ON", "DEFENCE_STACK_TIME", "DEFENCE_MAX_STACK_HITS", "DEFENCE_DELAY", "SAVE_HITS", "SAVE_VISITS", "SAVE_REFERERS", "SAVE_PATH_DATA", "HIT_DAYS", "SESSION_DAYS", "GUEST_DAYS", "PATH_DAYS"] as $k) {
        echo "eff $k=" . Option::get("statistic", $k, "(def)") . "\n";
    }
}
echo "\n== security module features\n";
if (CModule::IncludeModule("security")) {
    $chk = [
        "filter" => fn() => CSecurityFilter::IsActive(),
        "antivirus" => fn() => CSecurityAntiVirus::IsActive(),
        "session" => fn() => CSecuritySession::isActive(),
        "redirect" => fn() => CSecurityRedirect::IsActive(),
        "frame" => fn() => class_exists("CSecurityFrame") ? CSecurityFrame::IsActive() : "n/a",
        "otp" => fn() => class_exists("\\Bitrix\\Security\\Mfa\\Otp") ? \Bitrix\Security\Mfa\Otp::isOtpEnabled() : "n/a",
    ];
    foreach ($chk as $k => $f) {
        try {
            echo "$k=" . var_export($f(), true) . "\n";
        } catch (\Throwable $e) {
            echo "$k=ERR " . $e->getMessage() . "\n";
        }
    }
}
echo "\n== admins detail\n";
foreach ($c->query("SELECT ID, LOGIN, DATE_REGISTER, LAST_LOGIN, EXTERNAL_AUTH_ID, LID FROM b_user WHERE ID IN (1,5,8)")->fetchAll() as $r) echo implode(" | ", $r) . "\n";
echo "1c user groups: ";
foreach ($c->query("SELECT GROUP_ID FROM b_user_group WHERE USER_ID=5")->fetchAll() as $r) echo $r["GROUP_ID"] . " ";
echo "\nREST group 9 users: ";
foreach ($c->query("SELECT u.ID, u.LOGIN FROM b_user u JOIN b_user_group g ON g.USER_ID=u.ID AND g.GROUP_ID=9")->fetchAll() as $r) echo implode(":", $r) . " ";
echo "\n\n== stored auth by user\n";
foreach ($c->query("SELECT USER_ID, COUNT(*), MAX(LAST_AUTH) FROM b_user_stored_auth GROUP BY USER_ID")->fetchAll() as $r) echo implode(" | ", $r) . "\n";
echo "\n== agents: overdue (next < now-1d)\n";
foreach ($c->query("SELECT ID, MODULE_ID, NEXT_EXEC, LEFT(NAME,90) N FROM b_agent WHERE ACTIVE='Y' AND NEXT_EXEC < NOW()-INTERVAL 1 DAY")->fetchAll() as $r) echo implode(" | ", $r) . "\n";
echo "\n== agents total active=" . $c->queryScalar("SELECT COUNT(*) FROM b_agent WHERE ACTIVE='Y'") . "\n";
echo "\n== main options cache/agents\n";
foreach (["agents_use_crontab", "check_agents", "component_managed_cache_on", "auto_composite"] as $k) echo "$k=" . Option::get("main", $k, "(def)") . "\n";
echo "BX_COMP_MANAGED_CACHE " . (defined("BX_COMP_MANAGED_CACHE") ? "defined" : "not defined") . "\n";
echo "\n== exception_handling log in .settings.php\n";
$eh = \Bitrix\Main\Config\Configuration::getInstance()->get("exception_handling");
echo json_encode($eh, JSON_UNESCAPED_SLASHES) . "\n";
echo "\n== b_file without physical file (sample of iblock pictures)\n";
$miss = 0; $n = 0;
foreach ($c->query("SELECT SUBDIR, FILE_NAME FROM b_file WHERE MODULE_ID='iblock' ORDER BY ID DESC LIMIT 400")->fetchAll() as $r) {
    $n++;
    if (!is_file($_SERVER["DOCUMENT_ROOT"] . "/upload/" . $r["SUBDIR"] . "/" . $r["FILE_NAME"])) $miss++;
}
echo "checked=$n missing=$miss\n";
$big = $c->query("SELECT COUNT(*) N, SUM(FILE_SIZE>1048576) BIG, MAX(FILE_SIZE) MX, SUM(CONTENT_TYPE='image/webp') WEBP FROM b_file WHERE MODULE_ID='iblock'")->fetch();
echo "iblock files=" . $big["N"] . " >1MB=" . $big["BIG"] . " max=" . round($big["MX"] / 1048576, 1) . "MB webp=" . $big["WEBP"] . "\n";
