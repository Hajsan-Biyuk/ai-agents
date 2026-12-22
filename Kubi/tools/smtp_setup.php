<?php
// разовый: письма форм kub1000.ru (шаблон SEND_FORM #90) — через SMTP Яндекса от отдельного ящика.
// SMTP включается только для этого отправителя (b_main_mail_sender), остальная почта сайта идёт как раньше (mail()).
// без go — только чтение + проверка входа в ящик; go=on — включить; go=test — письмо на Web-Sheer@yandex.ru; go=off — откат.
// __KEY__, __SMTP_USER__, __SMTP_PASS_B64__ подставляет run_once.py (из Kubi/.env.smtp), файл на сервере живёт секунды.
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
set_exception_handler(function ($e) {
    echo "\nEXC " . get_class($e) . ": " . $e->getMessage() . " @ " . $e->getLine() . "\n";
});
use Bitrix\Main\Mail\Internal\SenderTable;
use Bitrix\Main\Mail\Sender;
use Bitrix\Main\Mail\Smtp\Config;

const TPL_ID = 90;
const FROM_ORIG = "#DEFAULT_EMAIL_FROM#";
const BOX = "__SMTP_USER__";
const HOST = "smtp.yandex.ru";
const PORT = 465;
const EXTRA = "/bitrix/.settings_extra.php";
const EXTRA_CODE = "<?php\n// kub1000: SMTP только для отправителей из b_main_mail_sender (письма форм), Sheer 21.12.2026\nreturn ['smtp' => ['value' => ['enabled' => true, 'debug' => false]]];\n";
$pass = base64_decode("__SMTP_PASS_B64__");
$go = (string) ($_GET["go"] ?? "");
$extraPath = $_SERVER["DOCUMENT_ROOT"] . EXTRA;
// debug=1 — журнал SMTP вне папки сайта (в нём логин/пароль в base64 — читать и сразу удалять)
define("DEBUG_LOG", dirname($_SERVER["DOCUMENT_ROOT"]) . "/smtp-debug.log");
define("EXTRA_CODE_DEBUG", str_replace("'debug' => false", "'debug' => true, 'log_file' => '" . DEBUG_LOG . "'", EXTRA_CODE));
function isOurs($path)
{
    return is_file($path) && in_array(file_get_contents($path), [EXTRA_CODE, EXTRA_CODE_DEBUG], true);
}

if (!filter_var(BOX, FILTER_VALIDATE_EMAIL) || $pass === "") {
    exit("нет логина/пароля из Kubi/.env.smtp\n");
}

function tpl()
{
    $m = CEventMessage::GetByID(TPL_ID)->Fetch();
    if (!$m || $m["EVENT_NAME"] !== "SEND_FORM") {
        exit("template " . TPL_ID . " not SEND_FORM\n");
    }
    return $m;
}
function senders()
{
    return SenderTable::getList(["filter" => ["=EMAIL" => BOX], "select" => ["ID", "IS_CONFIRMED", "OPTIONS"]])->fetchAll();
}
function checkLogin($pass)
{
    $cfg = new Config(["from" => BOX, "host" => HOST, "port" => PORT, "protocol" => "smtps", "login" => BOX, "password" => $pass]);
    // Config::check() тут молчит: модуль mail числится, но его файлов нет. Проверяем тем же PHPMailer, что и шлёт.
    $ctx = new \Bitrix\Main\Mail\Context();
    $ctx->setSmtp($cfg);
    $errors = new \Bitrix\Main\ErrorCollection();
    $ok = \Bitrix\Main\Mail\Smtp\Mailer::checkConnect($ctx, $errors);
    return [$ok, implode(" | ", array_map(fn($e) => $e->getMessage(), $errors->toArray()))];
}
function status($extraPath)
{
    $m = tpl();
    echo "шаблон #" . TPL_ID . ": FROM '{$m["EMAIL_FROM"]}' TO '{$m["EMAIL_TO"]}' BCC '{$m["BCC"]}'\n";
    echo EXTRA .
        ": " .
        (is_file($extraPath) ? "есть, md5 " . md5_file($extraPath) . (isOurs($extraPath) ? (file_get_contents($extraPath) === EXTRA_CODE ? " (наш)" : " (наш, С ЖУРНАЛОМ)") : " (ЧУЖОЙ)") : "нет") .
        "\n";
    echo "smtp в конфиге: " . json_encode(\Bitrix\Main\Config\Configuration::getValue("smtp")) . "\n";
    foreach (senders() as $s) {
        $o = $s["OPTIONS"]["smtp"] ?? [];
        echo "отправитель #{$s["ID"]} confirmed=" .
            ($s["IS_CONFIRMED"] ? "Y" : "N") .
            " smtp=" .
            ($o["server"] ?? "-") .
            ":" .
            ($o["port"] ?? "-") .
            " login=" .
            ($o["login"] ?? "-") .
            " пароль=" .
            (empty($o["password"]) ? "нет" : "есть") .
            "\n";
    }
    $c = Sender::getCustomSmtp(BOX);
    echo "ядро выберет для " . BOX . ": " . ($c ? $c->getHost() . ":" . $c->getPort() : "mail() (без SMTP)") . "\n";
}

[$ok, $err] = checkLogin($pass);
echo "вход в " . BOX . " через " . HOST . ":" . PORT . ": " . ($ok ? "OK" : "ОШИБКА " . $err) . "\n";

if ($go === "on") {
    if (!$ok) {
        exit("не включаю: ящик не пускает\n");
    }
    if (is_file($extraPath) && !isOurs($extraPath)) {
        exit("не включаю: " . EXTRA . " уже есть и он не наш\n");
    }
    $debug = ($_GET["debug"] ?? "") === "1";
    if (file_put_contents($extraPath, $debug ? EXTRA_CODE_DEBUG : EXTRA_CODE) === false) {
        exit("не смог записать " . EXTRA . "\n");
    }
    if (!$debug && is_file(DEBUG_LOG)) {
        echo "журнал SMTP: " . (unlink(DEBUG_LOG) ? "удалён" : "ОШИБКА удаления") . "\n";
    }
    if (!senders()) {
        $r = Sender::add([
            "EMAIL" => BOX,
            "NAME" => "kub1000.ru",
            "USER_ID" => 1,
            "IS_CONFIRMED" => true,
            "IS_PUBLIC" => false,
            "OPTIONS" => ["smtp" => ["server" => HOST, "port" => PORT, "protocol" => "smtps", "login" => BOX, "password" => $pass]],
        ]);
        echo "отправитель: " . (!empty($r["senderId"]) ? "добавлен #{$r["senderId"]}" : "ОШИБКА " . json_encode($r, JSON_UNESCAPED_UNICODE)) . "\n";
    }
    Sender::clearCustomSmtpCache(BOX);
    $m = tpl();
    if ($m["EMAIL_FROM"] === FROM_ORIG) {
        $em = new CEventMessage();
        echo $em->Update(TPL_ID, ["EMAIL_FROM" => BOX]) ? "шаблон: FROM '" . FROM_ORIG . "' -> '" . BOX . "'\n" : "шаблон: ОШИБКА {$em->LAST_ERROR}\n";
    } elseif ($m["EMAIL_FROM"] !== BOX) {
        echo "шаблон: FROM '{$m["EMAIL_FROM"]}' — не трогаю, ожидал '" . FROM_ORIG . "'\n";
    }
} elseif ($go === "test") {
    // одно письмо без события формы: проверяет путь bxmail → applyCustomSmtp → SMTP Яндекса; to=box — в сам ящик (смотреть Received по IMAP)
    $to = ($_GET["to"] ?? "") === "box" ? BOX : "Web-Sheer@yandex.ru";
    $sent = \Bitrix\Main\Mail\Mail::send([
        "TO" => $to,
        "SUBJECT" => "ТЕСТ Sheer: SMTP kub1000.ru " . date("d.m H:i"),
        "BODY" => "Проверка отправки почты сайта kub1000.ru через " . BOX . " (SMTP Яндекса). Не отвечать.",
        "HEADER" => ["From" => BOX],
        "CHARSET" => "UTF-8",
        "CONTENT_TYPE" => "text",
        "CONTEXT" => new \Bitrix\Main\Mail\Context(),
    ]);
    echo "тестовое письмо на $to: " . ($sent ? "отправлено" : "НЕ отправлено") . "\n";
} elseif ($go === "log") {
    // только ответы сервера и адреса конверта; строки AUTH (логин/пароль в base64) не печатаем
    foreach (is_file(DEBUG_LOG) ? file(DEBUG_LOG) : ["журнала нет\n"] as $l) {
        if (preg_match('/SERVER -> CLIENT: [245]\d\d|CLIENT -> SERVER: (MAIL FROM|RCPT TO)|SMTP ERROR|журнала нет/', $l)) {
            echo $l;
        }
    }
} elseif ($go === "off") {
    $m = tpl();
    if ($m["EMAIL_FROM"] === BOX) {
        $em = new CEventMessage();
        echo $em->Update(TPL_ID, ["EMAIL_FROM" => FROM_ORIG]) ? "шаблон: FROM -> '" . FROM_ORIG . "'\n" : "шаблон: ОШИБКА {$em->LAST_ERROR}\n";
    }
    foreach (senders() as $s) {
        echo "отправитель #{$s["ID"]}: " . (SenderTable::delete($s["ID"])->isSuccess() ? "удалён" : "ОШИБКА") . "\n";
    }
    Sender::clearCustomSmtpCache(BOX);
    if (is_file(DEBUG_LOG)) {
        echo "журнал SMTP: " . (unlink(DEBUG_LOG) ? "удалён" : "ОШИБКА удаления") . "\n";
    }
    if (isOurs($extraPath)) {
        echo EXTRA . ": " . (unlink($extraPath) ? "удалён" : "ОШИБКА удаления") . "\n";
    }
}
echo "\n";
status($extraPath);
