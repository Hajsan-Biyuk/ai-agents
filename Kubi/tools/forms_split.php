<?php
// разовый: заявка kub1000.ru = два письма события SEND_FORM.
//   #90 «для Битрикс24» — только info@kub1000.ru, без копий (отправитель меняет smtp_setup.php);
//   «копия» — от #DEFAULT_EMAIL_FROM#, кому #BCC# (адреса копии задают обработчики /local/tools/ajax*.php).
// без go — только чтение; go=on — разделить (+ общая копия all_bcc с Воронцовой очищается);
// go=nogmail — убрать тестовый gmail из копии; go=off — склеить обратно (#90 BCC "#BCC#[, тест]", копия удаляется).
// ключ __KEY__ подставляет run_once.py, файл на сервере живёт секунды.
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
use Bitrix\Main\Mail\Internal\EventMessageSiteTable;

const TPL_ID = 90;
const COPY_TO = "#BCC#";
const TEST_BCC = "iammai0105@gmail.com";
const OLD_ALL_BCC = "vorontsova@attikarus.ru";

function tpl($id)
{
    $m = CEventMessage::GetByID($id)->Fetch();
    return $m && $m["EVENT_NAME"] === "SEND_FORM" ? $m : null;
}
function copyTpl()
{
    $r = CEventMessage::GetList("id", "asc", ["TYPE_ID" => "SEND_FORM"]);
    while ($t = $r->Fetch()) {
        if ((int) $t["ID"] !== TPL_ID && $t["EMAIL_TO"] === COPY_TO) {
            return $t;
        }
    }
    return null;
}
function sites($id)
{
    return array_column(EventMessageSiteTable::getList(["filter" => ["=EVENT_MESSAGE_ID" => $id], "select" => ["SITE_ID"]])->fetchAll(), "SITE_ID");
}
function upd($id, array $f)
{
    $em = new CEventMessage();
    return $em->Update($id, $f) ? "OK" : "ОШИБКА {$em->LAST_ERROR}";
}
// как соберётся письмо по шаблону (DUPLICATE=Y — как у Event::send, тогда добавляется all_bcc)
function compiled($m, $bcc, $dup)
{
    $c = \Bitrix\Main\Mail\EventMessageCompiler::createInstance([
        "EVENT" => ["EVENT_NAME" => "SEND_FORM", "LID" => ["s1"], "DUPLICATE" => $dup],
        "FIELDS" => ["EMAIL" => "x@x", "BCC" => $bcc, "TITLE" => "test", "FIELDS" => ""],
        "MESSAGE" => $m,
        "SITE" => ["s1"],
        "CHARSET" => "UTF-8",
    ]);
    $c->compile();
    $h = $c->getMailHeaders();
    return "To=" . $c->getMailTo() . "  BCC=" . ($h["BCC"] ?? "-") . "  From=" . ($h["From"] ?? "-");
}

$m90 = tpl(TPL_ID) ?: exit("шаблон " . TPL_ID . " не SEND_FORM\n");
$go = (string) ($_GET["go"] ?? "");

if ($go === "on") {
    if (!in_array($m90["BCC"], ["#BCC#", "#BCC#, " . TEST_BCC, ""], true) || $m90["CC"] !== "") {
        exit("не трогаю: у #90 BCC '{$m90["BCC"]}' CC '{$m90["CC"]}'\n");
    }
    if (!copyTpl()) {
        $em = new CEventMessage();
        $id = $em->Add([
            "ACTIVE" => "Y",
            "EVENT_NAME" => "SEND_FORM",
            "LID" => sites(TPL_ID),
            "EMAIL_FROM" => "#DEFAULT_EMAIL_FROM#",
            "EMAIL_TO" => COPY_TO,
            "BCC" => TEST_BCC,
            "CC" => "",
            "REPLY_TO" => (string) $m90["REPLY_TO"],
            "SUBJECT" => $m90["SUBJECT"],
            "MESSAGE" => $m90["MESSAGE"],
            "BODY_TYPE" => $m90["BODY_TYPE"],
            "PRIORITY" => (string) $m90["PRIORITY"],
            "SITE_TEMPLATE_ID" => (string) $m90["SITE_TEMPLATE_ID"],
            "LANGUAGE_ID" => (string) $m90["LANGUAGE_ID"],
        ]);
        echo $id ? "копия: создан шаблон #$id\n" : "копия: ОШИБКА {$em->LAST_ERROR}\n";
        if (!$id) {
            exit();
        }
    }
    if ($m90["BCC"] !== "") {
        echo "#90 BCC '{$m90["BCC"]}' -> '': ", upd(TPL_ID, ["BCC" => ""]), "\n";
    }
    if (Option::get("main", "all_bcc") === OLD_ALL_BCC) {
        Option::set("main", "all_bcc", "");
        echo "all_bcc '" . OLD_ALL_BCC . "' -> ''\n";
    }
} elseif ($go === "nogmail") {
    $c = copyTpl();
    if ($c && $c["BCC"] === TEST_BCC) {
        echo "копия #{$c["ID"]} BCC -> '': ", upd($c["ID"], ["BCC" => ""]), "\n";
    }
} elseif ($go === "off") {
    $c = copyTpl();
    if ($c) {
        $bcc = trim("#BCC#, " . $c["BCC"], ", ");
        echo "#90 BCC -> '$bcc': ", upd(TPL_ID, ["BCC" => $bcc]), "\n";
        echo "копия #{$c["ID"]}: ", CEventMessage::Delete($c["ID"]) ? "удалена" : "ОШИБКА удаления", "\n";
    }
}

echo "\n";
$r = CEventMessage::GetList("id", "asc", ["TYPE_ID" => "SEND_FORM"]);
while ($t = $r->Fetch()) {
    echo "TPL #{$t["ID"]} {$t["ACTIVE"]} sites=" .
        implode(",", sites($t["ID"])) .
        " FROM='{$t["EMAIL_FROM"]}' TO='{$t["EMAIL_TO"]}' CC='{$t["CC"]}' BCC='{$t["BCC"]}' md5=" .
        md5($t["MESSAGE"]) .
        "\n";
    foreach (["ajax.php" => "sales_cr@kub1000.ru", "ajaxbuy.php" => "sales_cr@kub1000.ru, info@attikarus.ru, Web-Sheer@yandex.ru", "ajaxnew.php" => "haritonova@attikarus.ru"] as $h => $bcc) {
        echo "   $h: " . compiled($t, $bcc, "Y") . "\n";
    }
}
echo "all_bcc='" . Option::get("main", "all_bcc") . "'\n";
