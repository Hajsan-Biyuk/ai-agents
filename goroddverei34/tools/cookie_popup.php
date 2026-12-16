<?php
// Sheer 16.12.2026, goroddverei34.ru (s2): уведомление о cookie — родное маркетинговое окно Аспро
// (ИБ 39 «Маркетинговые окна», элемент 979 «Файлы cookie»). До правки окно было выключено, ссылка вела
// на несуществующий /include/licenses_detail.php. Запуск: tools/cookie_popup.sh check|apply|rollback.
use Bitrix\Main\Loader;

Loader::includeModule("iblock");
$mode = "__MODE__";
const IB = 39;
const ID = 979;

$was = [
    "ACTIVE" => "N",
    "PREVIEW_TEXT" =>
        'Мы используем файлы cookie, разработанные нашими специалистами и третьими лицами, для анализа событий на нашем веб-сайте, что позволяет нам улучшать взаимодействие с пользователями и обслуживание. Продолжая просмотр страниц нашего сайта, вы принимаете условия его использования. Более подробные сведения смотрите в нашей <a href="/include/licenses_detail.php">Политике в отношении файлов Cookie</a>.',
    "DELAY_SHOW" => "",
    "LS_TIMEOUT" => "",
    "NO_OVERLAY" => "",
];
$new = [
    "ACTIVE" => "Y",
    "PREVIEW_TEXT" =>
        'Мы используем файлы cookie, чтобы сайт работал корректно, и сервис «Яндекс Метрика» для анализа посещаемости. Продолжая пользоваться сайтом, вы соглашаетесь с этим. Подробнее — в <a href="/privacy-policy/">Политике конфиденциальности</a>.',
    "DELAY_SHOW" => "3",
    "LS_TIMEOUT" => "31536000", // после «Принимаю» не показывать год
    "NO_OVERLAY" => "Y", // не затемнять страницу
];

$state = function () {
    $o = CIBlockElement::GetList(
        [],
        ["IBLOCK_ID" => IB, "ID" => ID],
        false,
        false,
        ["ID", "IBLOCK_ID", "ACTIVE", "PREVIEW_TEXT"],
    )->GetNextElement();
    if (!$o) {
        return null;
    }
    $f = $o->GetFields();
    $p = $o->GetProperties();
    if (!isset($p["DELAY_SHOW"], $p["LS_TIMEOUT"], $p["NO_OVERLAY"])) {
        return null;
    }
    return [
        "ACTIVE" => $f["ACTIVE"],
        "PREVIEW_TEXT" => $f["~PREVIEW_TEXT"],
        "DELAY_SHOW" => (string) $p["DELAY_SHOW"]["VALUE"],
        "LS_TIMEOUT" => (string) $p["LS_TIMEOUT"]["VALUE"],
        "NO_OVERLAY" => (string) $p["NO_OVERLAY"]["VALUE_XML_ID"],
        "STOP_ACTIONS" => implode(
            ",",
            (array) $p["STOP_ACTIONS"]["VALUE_XML_ID"],
        ),
        "BTN1_TEXT" => (string) $p["BTN1_TEXT"]["VALUE"],
    ];
};
$set = function ($v) {
    $enum = CIBlockPropertyEnum::GetList(
        [],
        [
            "IBLOCK_ID" => IB,
            "CODE" => "NO_OVERLAY",
            "XML_ID" => "Y",
        ],
    )->Fetch();
    $el = new CIBlockElement();
    if (
        !$el->Update(ID, [
            "ACTIVE" => $v["ACTIVE"],
            "PREVIEW_TEXT" => $v["PREVIEW_TEXT"],
            "PREVIEW_TEXT_TYPE" => "html",
        ])
    ) {
        return "Update: " . $el->LAST_ERROR;
    }
    CIBlockElement::SetPropertyValuesEx(ID, IB, [
        "DELAY_SHOW" => $v["DELAY_SHOW"],
        "LS_TIMEOUT" => $v["LS_TIMEOUT"],
        "NO_OVERLAY" => $v["NO_OVERLAY"] === "Y" ? $enum["ID"] : false,
    ]);
    return "";
};
$same = function ($s, $v) {
    foreach ($v as $k => $x) {
        if ($s[$k] !== $x) {
            return false;
        }
    }
    return true;
};

$s = $state();
if (!$s) {
    exit("STOP: элемента " . ID . " нет\n");
}
echo "сейчас: ", json_encode($s, JSON_UNESCAPED_UNICODE), "\n";
echo "как было до правки: ",
    $same($s, $was) ? "да" : "нет",
    ", как надо: ",
    $same($s, $new) ? "да" : "нет",
    "\n";
if ($mode === "check") {
    exit();
}
[$from, $to] = $mode === "rollback" ? [$new, $was] : [$was, $new];
if ($same($s, $to)) {
    exit("уже сделано\n");
}
if (!$same($s, $from)) {
    exit("STOP: окно правили вручную — сверить\n");
}
$err = $set($to);
$s = $state();
if ($err !== "" || !$same($s, $to)) {
    $set($from);
    exit(
        "STOP: $err не записалось, откат: " .
            json_encode($state(), JSON_UNESCAPED_UNICODE) .
            "\n"
    );
}
echo "записано: ", json_encode($s, JSON_UNESCAPED_UNICODE), "\nDONE\n";
