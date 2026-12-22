<?php
// разовый: тестовый gmail в скрытую копию шаблона SEND_FORM #90 (одно письмо, без дублей all_bcc).
// без go — только чтение; go=add — BCC "#BCC#" → BCC_TEST; go=gmail — "#BCC#" → BCC_GMAIL; go=del — обратно "#BCC#".
// ключ __KEY__ подставляет загрузчик, файл на сервере живёт секунды.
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
use Bitrix\Main\Config\Option;

const TPL_ID = 90;
const BCC_ORIG = "#BCC#";
const BCC_GMAIL = "#BCC#, iammai0105@gmail.com"; // 21.12, первый тест — только gmail
const BCC_TEST = "#BCC#, iammai0105@gmail.com, Web-Sheer@yandex.ru";

function tpl()
{
    $m = CEventMessage::GetByID(TPL_ID)->Fetch();
    if (!$m || $m["EVENT_NAME"] !== "SEND_FORM") {
        exit("template " . TPL_ID . " not SEND_FORM\n");
    }
    return $m;
}
// как письмо соберётся у каждого обработчика (DUPLICATE=Y — как у Event::send, тогда добавляется all_bcc)
function compiled($m, $bcc, $dup)
{
    $c = \Bitrix\Main\Mail\EventMessageCompiler::createInstance([
        "EVENT" => ["EVENT_NAME" => "SEND_FORM", "LID" => ["s1"], "DUPLICATE" => $dup],
        "FIELDS" => ["EMAIL" => "test@x", "BCC" => $bcc, "TITLE" => "test", "FIELDS" => ""],
        "MESSAGE" => $m,
        "SITE" => ["s1"],
        "CHARSET" => "UTF-8",
    ]);
    $c->compile();
    $h = $c->getMailHeaders();
    return "To=" . $c->getMailTo() . "\tBCC=" . ($h["BCC"] ?? "-") . "\tFrom=" . ($h["From"] ?? "-");
}
function setBcc(array $froms, $to)
{
    $m = tpl();
    $from = $m["BCC"];
    if (!in_array($from, $froms, true)) {
        return "SKIP BCC is '$from', expected one of: " . implode(" | ", $froms);
    }
    $em = new CEventMessage();
    return $em->Update(TPL_ID, ["BCC" => $to]) ? "UPDATED BCC '$from' -> '$to'" : "ERROR {$em->LAST_ERROR}";
}

$go = (string) ($_GET["go"] ?? "");
if ($go === "add") {
    echo setBcc([BCC_ORIG, BCC_GMAIL], BCC_TEST), "\n";
} elseif ($go === "gmail") {
    // 22.12: только тестовый gmail, без Web-Sheer
    echo setBcc([BCC_ORIG], BCC_GMAIL), "\n";
} elseif ($go === "del") {
    echo setBcc([BCC_TEST, BCC_GMAIL], BCC_ORIG), "\n";
}

$m = tpl();
echo "TPL\t", json_encode(array_intersect_key($m, array_flip(["ID", "ACTIVE", "EVENT_NAME", "EMAIL_FROM", "EMAIL_TO", "CC", "BCC", "REPLY_TO", "SUBJECT", "BODY_TYPE"])), JSON_UNESCAPED_UNICODE), "\n";
echo "TPL_MD5_MESSAGE\t", md5($m["MESSAGE"]), "\n";
echo "MAIL ajax.php (send)\t", compiled($m, "", "Y"), "\n";
echo "MAIL ajax.php (file)\t", compiled($m, "", ""), "\n";
echo "MAIL ajaxbuy.php\t", compiled($m, "vorontsova@attikarus.ru, info@attikarus.ru, Web-Sheer@yandex.ru", "Y"), "\n";
echo "MAIL ajaxnew.php\t", compiled($m, "haritonova@attikarus.ru", "Y"), "\n";
$r = CEventMessage::GetList("id", "asc", ["TYPE_ID" => "SEND_FORM"]);
while ($t = $r->Fetch()) {
    echo "SEND_FORM_TPL\t{$t["ID"]}\t{$t["ACTIVE"]}\tTO={$t["EMAIL_TO"]}\tBCC={$t["BCC"]}\n";
}
echo "OPT\tall_bcc=", Option::get("main", "all_bcc"), "\n";
global $DB;
$q = $DB->Query("SELECT ID, DATE_INSERT, DATE_EXEC, SUCCESS_EXEC, DUPLICATE, C_FIELDS FROM b_event WHERE EVENT_NAME='SEND_FORM' ORDER BY ID DESC LIMIT 12");
while ($e = $q->Fetch()) {
    $c = @unserialize($e["C_FIELDS"], ["allowed_classes" => false]);
    $title = is_array($c) ? $c["TITLE"] ?? "" : "";
    $test = is_array($c) && mb_stripos((string) ($c["FIELDS"] ?? ""), "ТЕСТ Sheer") !== false ? "TEST" : "";
    echo "EVENT\t{$e["ID"]}\t{$e["DATE_INSERT"]}\t{$e["DATE_EXEC"]}\tok={$e["SUCCESS_EXEC"]}\tdup={$e["DUPLICATE"]}\t$title\t$test\n";
}
// тестовые вложения форм (test-sheer.pdf в upload/mailatt); go=delfiles — удалить только их
$q = $DB->Query("SELECT ID, TIMESTAMP_X, SUBDIR, FILE_NAME, ORIGINAL_NAME, FILE_SIZE FROM b_file WHERE SUBDIR LIKE 'mailatt/%' AND TIMESTAMP_X >= '2026-12-21 00:00:00' ORDER BY ID");
while ($f = $q->Fetch()) {
    $del = "";
    if ($go === "delfiles" && $f["ORIGINAL_NAME"] === "test-sheer.pdf") {
        CFile::Delete($f["ID"]);
        $del = " DELETED";
    }
    echo "FILE\t{$f["ID"]}\t{$f["TIMESTAMP_X"]}\t{$f["SUBDIR"]}/{$f["FILE_NAME"]}\t{$f["ORIGINAL_NAME"]}\t{$f["FILE_SIZE"]}$del\n";
}
