<?php
// Заявки с посадки «Распродажа выставочных образцов» (шаблон rc_sale/landing.php): бронь, консультация,
// подбор по размеру (с файлом плана), запись в салон.
// → инфоблок-форма «Распродажа образцов Häcker» (rc_sale_lp_leads), письмо RC_SALE_LP_LEAD (+ файл вложением),
//   Telegram — тем же событием aspro.allcorp3 OnAfterFormSend, что и формы Аспро (RichcomfortTg, шифр источника).
// reCAPTCHA v3 — ключи и вкл/выкл из настроек Аспро. Исходник: Cursor-sheer/Richcomfort/redesign/site.
define("NO_KEEP_STATISTIC", true);
define("NO_AGENT_STATISTIC", true);
define("NO_AGENT_CHECK", true);
define("STOP_STATISTICS", true);
require $_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php";

use Bitrix\Main\Config\Option;
use Bitrix\Main\Loader;

header("Content-Type: application/json; charset=utf-8");
$reply = function ($code, $error = "") {
    http_response_code($code);
    echo json_encode($error === "" ? ["ok" => true] : ["ok" => false, "error" => $error], JSON_UNESCAPED_UNICODE);
    die();
};
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    $reply(405, "Только POST");
}
Loader::includeModule("iblock");

$aspro = fn($k, $def = "") => Option::get("aspro.allcorp3", $k, $def, "s1");
$phoneHelp = "";
$ph = preg_replace("/\D+/", "", $aspro("HEADER_PHONES_array_PHONE_VALUE_0"));
if ($ph !== "") {
    $phoneHelp = " Или позвоните: " . $aspro("HEADER_PHONES_array_PHONE_VALUE_0") . ".";
}
$in = fn($k, $len = 200) => mb_substr(trim(preg_replace("/\s+/u", " ", strip_tags((string) ($_POST[$k] ?? "")))), 0, $len);

// бот: заполнил скрытое поле
if ($in("website") !== "") {
    $reply(200);
}

$TYPES = ["bron" => "Бронь образца", "konsult" => "Консультация", "podbor" => "Подбор по размеру", "zapis" => "Запись в салон"];
$type = (string) ($_POST["type"] ?? "");
if (!isset($TYPES[$type])) {
    $reply(400, "Неизвестная форма.");
}

$name = $in("name", 60);
$digits = preg_replace("/\D+/", "", (string) ($_POST["phone"] ?? ""));
if (strlen($digits) === 11 && $digits[0] === "8") {
    $digits = "7" . substr($digits, 1);
}
if ($name === "" || mb_strlen($name) < 2) {
    $reply(400, "Укажите имя.");
}
if (strlen($digits) !== 11 || $digits[0] !== "7") {
    $reply(400, "Укажите телефон в формате +7 (999) 999-99-99.");
}
if (($_POST["consent"] ?? "") !== "Y") {
    $reply(400, "Нужно согласие на обработку персональных данных.");
}
$phone = sprintf("+7 (%s) %s-%s-%s", substr($digits, 1, 3), substr($digits, 4, 3), substr($digits, 7, 2), substr($digits, 9, 2));

// reCAPTCHA v3, как у форм Аспро. Порог не выше 0,5: у Аспро стоит 0,9, с ним отсекаются и живые люди.
// Google не ответил — заявку принимаем (лучше спам, чем потерянный клиент).
$captchaNote = "";
if ($aspro("USE_GOOGLE_RECAPTCHA") === "Y" && $aspro("GOOGLE_RECAPTCHA_VERSION") === "3" && ($secret = $aspro("GOOGLE_RECAPTCHA_PRIVATE_KEY")) !== "") {
    $token = (string) ($_POST["token"] ?? "");
    if ($token === "") {
        $reply(400, "Не удалось проверить, что вы не робот. Обновите страницу и отправьте ещё раз." . $phoneHelp);
    }
    $http = new \Bitrix\Main\Web\HttpClient(["socketTimeout" => 5, "streamTimeout" => 5]);
    $res = json_decode((string) $http->post("https://www.google.com/recaptcha/api/siteverify", [
        "secret" => $secret,
        "response" => $token,
        "remoteip" => $_SERVER["REMOTE_ADDR"] ?? "",
    ]), true);
    if (!is_array($res)) {
        $captchaNote = "капча не проверена: Google не ответил";
    } elseif (empty($res["success"]) || (isset($res["score"]) && $res["score"] < min(0.5, (float) $aspro("GOOGLE_RECAPTCHA_MIN_SCORE", "0.5")))) {
        $reply(400, "Проверка на робота не пройдена. Обновите страницу и отправьте ещё раз." . $phoneHelp);
    }
}

// файл плана — только в подборе
$plan = null;
if ($type === "podbor" && !empty($_FILES["plan"]["name"])) {
    $f = $_FILES["plan"];
    $ext = strtolower(pathinfo((string) $f["name"], PATHINFO_EXTENSION));
    if ($f["error"] !== UPLOAD_ERR_OK || !is_uploaded_file($f["tmp_name"])) {
        $reply(400, "Файл не загрузился, попробуйте ещё раз или пришлите план в мессенджер.");
    }
    if ($f["size"] > 15 * 1024 * 1024) {
        $reply(400, "Файл больше 15 МБ — пришлите его в мессенджер.");
    }
    if (!in_array($ext, ["jpg", "jpeg", "png", "gif", "webp", "heic", "heif", "pdf", "dwg", "dxf"], true)) {
        $reply(400, "Подходят фото, PDF или DWG.");
    }
    $safe = (string) preg_replace("/[^\w.\- ]+/u", "_", (string) $f["name"]); // null при битом UTF-8
    $plan = [
        "name" => $safe !== "" ? mb_substr($safe, -120) : "plan." . $ext,
        "type" => (string) $f["type"],
        "tmp_name" => $f["tmp_name"],
        "error" => 0,
        "size" => (int) $f["size"],
        "MODULE_ID" => "iblock",
    ];
}

$walls = implode(" × ", array_filter([$in("w1", 6), $in("w2", 6)], fn($v) => $v !== "" && ctype_digit($v)));
$kitchen = $in("kitchen", 120);
$formType = $TYPES[$type];
if ($type === "bron" && $kitchen !== "") {
    $formType .= ": " . preg_replace("/\s+—.*$/u", "", $kitchen);
}
if ($type === "konsult" && $in("context", 80) !== "") {
    $formType .= " (кнопка «" . $in("context", 80) . "»)";
}
$values = array_filter([
    "FORM_TYPE" => $formType,
    "KITCHEN" => $kitchen,
    "FIO" => $name,
    "PHONE" => $phone,
    "SHAPE" => $type === "podbor" ? $in("shape", 60) : "",
    "WALLS" => $type === "podbor" ? $walls : "",
    "PLAN" => $plan,
    "CITY" => $type === "podbor" ? $in("city", 80) : "",
    "VIA" => $type === "podbor" ? $in("via", 40) : "",
    "VISIT" => $type === "zapis" ? $in("visit", 80) : "",
    "TG_NEWS" => $type === "zapis" && $in("tg_news", 5) !== "" ? "Да" : "",
], fn($v) => $v !== "" && $v !== null);

$ib = CIBlock::GetList([], ["CODE" => "rc_sale_lp_leads", "CHECK_PERMISSIONS" => "N"])->Fetch();
if (!$ib) {
    $reply(500, "Форма временно не работает." . $phoneHelp);
}
$IB = (int) $ib["ID"];
$el = new CIBlockElement();
$id = $el->Add([
    "IBLOCK_ID" => $IB,
    "ACTIVE" => "Y",
    "NAME" => $formType . " — " . $name,
    "PREVIEW_TEXT" => $captchaNote,
    "PROPERTY_VALUES" => $values,
]);
if (!$id) {
    AddMessage2Log("rc_sale_lead: " . $el->LAST_ERROR, "rc_sale_lp");
    $reply(500, "Не удалось сохранить заявку." . $phoneHelp);
}

// письмо: поля списком в порядке свойств, файл — вложением
$lines = [];
$fileIds = [];
$r = CIBlockProperty::GetList(["SORT" => "ASC"], ["IBLOCK_ID" => $IB]);
while ($p = $r->Fetch()) {
    if (!isset($values[$p["CODE"]])) {
        continue;
    }
    if ($p["PROPERTY_TYPE"] === "F") {
        $fv = CIBlockElement::GetProperty($IB, $id, [], ["CODE" => $p["CODE"]])->Fetch();
        if ($fv && (int) $fv["VALUE"]) {
            $fileIds[] = (int) $fv["VALUE"];
            $lines[] = $p["NAME"] . ": во вложении";
        }
        continue;
    }
    $lines[] = $p["NAME"] . ": " . $values[$p["CODE"]];
}
if ($captchaNote !== "") {
    $lines[] = "Внимание: " . $captchaNote;
}
$ref = (string) ($_SERVER["HTTP_REFERER"] ?? "");
$page = $ref !== "" && class_exists("TZ_Messages") ? TZ_Messages::page_url($ref) : preg_replace("/[?#].*$/", "", $ref);
$source = class_exists("TZ_Source") ? strip_tags(implode("\n", TZ_Source::lines())) : "";
CEvent::Send("RC_SALE_LP_LEAD", "s1", [
    "FORM_TYPE" => $formType,
    "LEAD" => implode("\n", $lines),
    "PAGE" => $page,
    "SOURCE" => $source,
    "ADMIN_URL" => "https://" . $_SERVER["HTTP_HOST"] . "/bitrix/admin/iblock_element_edit.php?IBLOCK_ID={$IB}&type=aspro_allcorp3_form&ID={$id}&lang=ru",
], "N", "", $fileIds);

// Telegram и всё, что подписано на формы Аспро (сейчас — RichcomfortTg::onFormSend из /local/php_interface/init.php)
$arFields = ["IBLOCK_ID" => $IB, "ID" => $id, "PROPERTY_VALUES" => $values];
foreach (GetModuleEvents("aspro.allcorp3", "OnAfterFormSend", true) as $ev) {
    ExecuteModuleEventEx($ev, [&$arFields]);
}

$reply(200);
