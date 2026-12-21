<?php
// разовый, только чтение: чем Битрикс kub1000.ru умеет слать почту через SMTP.
// ключ __KEY__ подставляет загрузчик (run_once.py), файл на сервере живёт секунды.
define("NO_KEEP_STATISTIC", true);
define("NOT_CHECK_PERMISSIONS", true);
if (!hash_equals("__KEY__", (string) ($_GET["k"] ?? ""))) {
    http_response_code(404);
    exit();
}
register_shutdown_function(function () {
    $e = error_get_last();
    if ($e && in_array($e["type"], [E_ERROR, E_PARSE, E_COMPILE_ERROR, E_CORE_ERROR], true)) {
        echo "\nFATAL {$e["message"]} @ {$e["line"]}\n";
    }
});
require $_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php";
header("Content-Type: text/plain; charset=utf-8");

$main = $_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main";
include $main . "/classes/general/version.php";
echo "SM_VERSION " . (defined("SM_VERSION") ? SM_VERSION : "?") . "\n";
$mv = [];
include $main . "/install/version.php";
echo "main " . ($arModuleVersion["VERSION"] ?? "?") . ", PHP " . PHP_VERSION . "\n";
echo "smtp in .settings.php: " . var_export(\Bitrix\Main\Config\Configuration::getValue("smtp"), true) . "\n";
echo "mail module: " . (\Bitrix\Main\ModuleManager::isModuleInstalled("mail") ? "Y" : "N") . "\n";
echo "custom_mail: " . (function_exists("custom_mail") ? "Y" : "N") . "\n";
foreach (["/bitrix/php_interface/init.php", "/local/php_interface/init.php", "/bitrix/php_interface/dbconn.php"] as $f) {
    $p = $_SERVER["DOCUMENT_ROOT"] . $f;
    if (is_file($p)) {
        $t = file_get_contents($p);
        echo "$f: " . (preg_match("/smtp|custom_mail|OnBeforeMailSend|PHPMailer/i", $t) ? "есть упоминание smtp/custom_mail/OnBeforeMailSend" : "smtp нет") . "\n";
    }
}
// где ядро решает слать через SMTP
foreach (["lib/mail/mail.php", "lib/mail/event.php", "lib/mail/context.php", "lib/mail/smtp/mailer.php", "lib/mail/smtp/config.php", "lib/mail/sender.php"] as $f) {
    $p = "$main/$f";
    if (!is_file($p)) {
        echo "\n== $f: нет\n";
        continue;
    }
    echo "\n== $f\n";
    foreach (file($p) as $i => $line) {
        if (preg_match("/smtp|function send|function getInstance|getSmtp|setSmtp|OnBeforeMailSend|prepareSmtp|getDefaultSmtp/i", $line)) {
            echo $i + 1 . ": " . rtrim($line) . "\n";
        }
    }
}
// обработчики событий почты
echo "\n== обработчики OnBeforeMailSend / OnBeforeEventSend\n";
foreach (["OnBeforeMailSend", "OnBeforeEventSend", "OnBeforeEventAdd"] as $ev) {
    foreach (\Bitrix\Main\EventManager::getInstance()->findEventHandlers("main", $ev) as $h) {
        echo "$ev: " . ($h["TO_MODULE_ID"] ?? "") . " " . print_r($h["CALLBACK"] ?? ($h["TO_CLASS"] ?? "") . "::" . ($h["TO_METHOD"] ?? ""), true) . "\n";
    }
}
// отправители с SMTP в b_main_mail_sender (без паролей)
$conn = \Bitrix\Main\Application::getConnection();
if ($conn->isTableExists("b_main_mail_sender")) {
    $r = $conn->query("SELECT ID, EMAIL, IS_CONFIRMED, IS_PUBLIC, OPTIONS FROM b_main_mail_sender");
    echo "\n== b_main_mail_sender\n";
    while ($row = $r->fetch()) {
        $o = @unserialize($row["OPTIONS"], ["allowed_classes" => false]);
        $s = is_array($o) && isset($o["smtp"]) ? $o["smtp"] : null;
        echo "{$row["ID"]} {$row["EMAIL"]} confirmed={$row["IS_CONFIRMED"]} public={$row["IS_PUBLIC"]} smtp=" .
            ($s ? ($s["server"] ?? "") . ":" . ($s["port"] ?? "") . " login=" . ($s["login"] ?? "") : "нет") .
            "\n";
    }
} else {
    echo "\nb_main_mail_sender нет\n";
}
echo "\nDEFAULT_EMAIL_FROM s1: " . \Bitrix\Main\Config\Option::get("main", "email_from") . "\n";
$s = CSite::GetByID("s1")->Fetch();
echo "site s1 EMAIL: " . ($s["EMAIL"] ?? "") . "\n";
echo "openssl: " . (extension_loaded("openssl") ? "Y" : "N") . "\n";
foreach (["smtp.yandex.ru:465", "smtp.yandex.ru:587"] as $hp) {
    [$h, $port] = explode(":", $hp);
    $t0 = microtime(true);
    $fp = @fsockopen(($port === "465" ? "ssl://" : "") . $h, (int) $port, $en, $es, 5);
    echo "connect $hp: " . ($fp ? "OK " . trim((string) fgets($fp, 512)) : "FAIL $en $es") . sprintf(" (%.2fs)", microtime(true) - $t0) . "\n";
    if ($fp) {
        fclose($fp);
    }
}
