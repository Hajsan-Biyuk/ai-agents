<?php
// разовый, диагностика: письмо формы (последнее тестовое событие SEND_FORM) через SMTP Яндекса с журналом ответов сервера.
// Получатели только тестовые: To=Web-Sheer@yandex.ru, BCC из шаблона без all_bcc. Настройки сайта не меняет.
// v=nobcc — без строки BCC, to=info — получатель info@kub1000.ru. __KEY__, __SMTP_USER__, __SMTP_PASS_B64__ подставляет run_once.py.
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
use Bitrix\Main\Mail;

const BOX = "__SMTP_USER__";
$pass = base64_decode("__SMTP_PASS_B64__");

$ev = Mail\Internal\EventTable::getList(["filter" => ["=EVENT_NAME" => "SEND_FORM"], "order" => ["ID" => "DESC"], "limit" => 1])->fetch();
$fields = $ev["C_FIELDS"];
if (strpos(implode(" ", array_map("strval", $fields)), "ТЕСТ Sheer") === false) {
    exit("последнее событие #{$ev["ID"]} не тестовое — не трогаю\n");
}
$fields["BCC"] = "";
$tpl = CEventMessage::GetByID(90)->Fetch();
$tpl["EMAIL_FROM"] = BOX;
$tpl["EMAIL_TO"] = ($_GET["to"] ?? "") === "info" ? "info@kub1000.ru" : "Web-Sheer@yandex.ru"; // to=info — как у настоящего письма
$msg = Mail\EventMessageCompiler::createInstance([
    "EVENT" => ["EVENT_NAME" => "SEND_FORM", "LID" => ["s1"], "DUPLICATE" => "N"],
    "FIELDS" => $fields,
    "MESSAGE" => $tpl,
    "SITE" => ["s1"],
    "CHARSET" => "UTF-8",
]);
$msg->compile();
$ctx = new Mail\Context();
$ctx->setSmtp(new Mail\Smtp\Config(["from" => BOX, "host" => "smtp.yandex.ru", "port" => 465, "protocol" => "smtps", "login" => BOX, "password" => $pass]));
$mail = Mail\Mail::createInstance([
    "TO" => $msg->getMailTo(),
    "SUBJECT" => $msg->getMailSubject(),
    "BODY" => $msg->getMailBody(),
    "HEADER" => $msg->getMailHeaders(),
    "CHARSET" => $msg->getMailCharset(),
    "CONTENT_TYPE" => $msg->getMailContentType(),
    "ATTACHMENT" => [],
    "CONTEXT" => $ctx,
]);
$headers = $mail->getHeaders();
if (($_GET["v"] ?? "") === "nobcc") {
    $headers = preg_replace("/^BCC:.*(\r?\n|$)/im", "", $headers);
}
echo "событие #{$ev["ID"]}, To={$mail->getTo()}\n--- заголовки ---\n$headers\n--- SMTP ---\n";

$m = Mail\Smtp\Mailer::getInstance($ctx);
$log = [];
$m->SMTPDebug = 3;
$m->Debugoutput = function ($s) use (&$log) {
    $log[] = rtrim($s);
};
$ok = $m->sendMailBySmtp($mail->getTo(), $mail->getSubject(), $mail->getBody(), $headers, "");
foreach ($log as $l) {
    // только ответы сервера и конверт; учётные данные и тело письма не печатаем
    if (preg_match("/SERVER -> CLIENT|CLIENT -> SERVER: (EHLO|MAIL FROM|RCPT TO|DATA|QUIT|\\.$)|ERROR|Connection|failed/i", $l) && !preg_match("/AUTH|credentials/i", $l)) {
        echo $l . "\n";
    }
}
echo "\nрезультат: " . ($ok ? "отправлено" : "НЕ отправлено, ErrorInfo: " . $m->ErrorInfo) . "\n";
