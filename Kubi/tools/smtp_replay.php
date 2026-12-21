<?php
// разовый, диагностика: последнее тестовое событие SEND_FORM повторно через обработчик ядра (Event::sendImmediate),
// SMTP Яндекса только в памяти этого запроса, получатели подменены на тестовые (To=Web-Sheer, без all_bcc).
// Настройки сайта и b_event не меняет. __KEY__, __SMTP_USER__, __SMTP_PASS_B64__ подставляет run_once.py.
define("NO_KEEP_STATISTIC", true);
define("NOT_CHECK_PERMISSIONS", true);
if (!hash_equals("__KEY__", (string) ($_GET["k"] ?? ""))) {
    http_response_code(404);
    exit();
}
register_shutdown_function(function () {
    $e = error_get_last();
    if ($e && in_array($e["type"], [E_ERROR, E_PARSE, E_COMPILE_ERROR, E_CORE_ERROR], true)) {
        echo "\nFATAL {$e["message"]} @ {$e["file"]}:{$e["line"]}\n";
    }
});
require $_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php";
header("Content-Type: text/plain; charset=utf-8");
set_exception_handler(function ($e) {
    echo "\nEXC " . get_class($e) . ": " . $e->getMessage() . " @ " . $e->getFile() . ":" . $e->getLine() . "\n";
});
use Bitrix\Main\Mail;

const BOX = "__SMTP_USER__";
$GLOBALS["SMTP_CFG"] = new Mail\Smtp\Config(["from" => BOX, "host" => "smtp.yandex.ru", "port" => 465, "protocol" => "smtps", "login" => BOX, "password" => base64_decode("__SMTP_PASS_B64__")]);
$GLOBALS["SMTP_LOG"] = [];

$ev = Mail\Internal\EventTable::getList(["filter" => ["=EVENT_NAME" => "SEND_FORM"], "order" => ["ID" => "DESC"], "limit" => 1])->fetch();
if (strpos(implode(" ", array_map("strval", $ev["C_FIELDS"])), "ТЕСТ Sheer") === false) {
    exit("последнее событие #{$ev["ID"]} не тестовое — не трогаю\n");
}
\Bitrix\Main\Config\Configuration::getInstance()->add("smtp", ["enabled" => true, "debug" => false]); // только в памяти

AddEventHandler("main", "OnBeforeEventSend", function (&$fields, &$message, $context) {
    $fields["BCC"] = "";
    $message["EMAIL_TO"] = "Web-Sheer@yandex.ru";
    $message["EMAIL_FROM"] = BOX;
    $context->setSmtp($GLOBALS["SMTP_CFG"]);
    $m = Mail\Smtp\Mailer::getInstance($context); // тот же экземпляр достанет bxmail (ключ = контекст)
    $m->SMTPDebug = 3;
    $m->Debugoutput = function ($s) {
        $GLOBALS["SMTP_LOG"][] = rtrim($s);
    };
});
AddEventHandler("main", "OnBeforePhpMail", function ($a) {
    // старый AddEventHandler получает сразу объект arguments
    echo "bxmail: to={$a->to}\n--- заголовки ---\n{$a->additional_headers}\n--- тело: " . strlen($a->message) . " байт, smtp в контексте: " . ($a->context->getSmtp() ? "да" : "нет") . "\n";
});

$data = ["EVENT_NAME" => $ev["EVENT_NAME"], "LID" => $ev["LID"], "C_FIELDS" => $ev["C_FIELDS"], "DUPLICATE" => "N", "MESSAGE_ID" => $ev["MESSAGE_ID"], "LANGUAGE_ID" => $ev["LANGUAGE_ID"]];
echo "событие #{$ev["ID"]} LID={$ev["LID"]} MESSAGE_ID={$ev["MESSAGE_ID"]}\n";
$r = Mail\Event::sendImmediate($data);
echo "\n--- SMTP ---\n";
foreach ($GLOBALS["SMTP_LOG"] as $l) {
    // только ответы сервера и конверт; учётные данные и тело письма не печатаем
    if (
        preg_match("/SERVER -> CLIENT|CLIENT -> SERVER: (EHLO|MAIL FROM|RCPT TO|DATA|QUIT|\\.$)|ERROR|Connection|failed/i", $l) &&
        !preg_match("/AUTH|credentials|^CLIENT -> SERVER: [A-Za-z0-9+\\/=]{8,}$/", $l)
    ) {
        echo $l . "\n";
    }
}
echo "\nрезультат handleEvent: $r (Y — отправлено, F — ошибка, 0 — шаблон не найден)\n";
