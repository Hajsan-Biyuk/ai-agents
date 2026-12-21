<?php
// Разовый (run_php_once): правки под слайды «Собрать подарочный набор», krasnikovwine.ru, 21.12.2026.
// Сверяет md5 оригиналов → копии в kw_gift_backup_20261221 → свойство BTN_TEXT в ИБ 5 → запись файлов → сброс кеша.
// Режимы: dry — только сверка; rollback — вернуть файлы из копий. Ошибка записи любого файла → возврат всех.
$D = json_decode(base64_decode("__DATA__"), true);
$root = $_SERVER["DOCUMENT_ROOT"];
$bak = $root . "/bitrix/php_interface/include/kw_gift_backup_20261221";
$bakName = function ($path) use ($bak) {
    return $bak . "/" . str_replace("/", "__", ltrim($path, "/"));
};
$restore = function (array $files) use ($root, $bakName) {
    foreach ($files as $f) {
        $b = $bakName($f["path"]);
        $ok = is_file($b) && md5_file($b) === $f["orig"] && file_put_contents($root . $f["path"], file_get_contents($b), LOCK_EX) !== false;
        if (function_exists("opcache_invalidate")) {
            @opcache_invalidate($root . $f["path"], true);
        }
        echo $ok ? "возвращён " : "НЕ ВОЗВРАЩЁН ", $f["path"], " md5 ", md5_file($root . $f["path"]), "\n";
    }
};

if ($D["mode"] === "rollback") {
    $restore($D["files"]);
    BXClearCache(true, "/s1/");
    echo "кеш /s1/ сброшен\n";
    return;
}

foreach ($D["files"] as $f) {
    $cur = md5_file($root . $f["path"]);
    echo $f["path"], ": ", $cur === $f["md5"] ? "уже новая" : ($cur === $f["orig"] ? "оригинал" : "ЧУЖАЯ ВЕРСИЯ $cur"), "\n";
    if ($cur !== $f["md5"] && $cur !== $f["orig"]) {
        echo "СТОП: файл на сайте изменился, ничего не меняю\n";
        return;
    }
}
if ($D["mode"] === "dry") {
    return;
}

if (!is_dir($bak) && !mkdir($bak, 0755, true)) {
    echo "СТОП: не создать $bak\n";
    return;
}
foreach ($D["files"] as $f) {
    $b = $bakName($f["path"]);
    if (!is_file($b) && md5_file($root . $f["path"]) === $f["orig"]) {
        copy($root . $f["path"], $b);
    }
    if (!is_file($b) || md5_file($b) !== $f["orig"]) {
        echo "СТОП: нет копии оригинала $b\n";
        return;
    }
}
echo "копии: $bak\n";

CModule::IncludeModule("iblock");
$prop = CIBlockProperty::GetList([], ["IBLOCK_ID" => 5, "CODE" => "BTN_TEXT", "CHECK_PERMISSIONS" => "N"])->Fetch();
if ($prop) {
    echo "свойство BTN_TEXT уже есть, ID ", $prop["ID"], "\n";
} else {
    $ibp = new CIBlockProperty();
    $pid = $ibp->Add([
        "IBLOCK_ID" => 5,
        "NAME" => "Текст кнопки (пусто — ЗАРЕЗЕРВИРОВАТЬ)",
        "CODE" => "BTN_TEXT",
        "PROPERTY_TYPE" => "S",
        "ACTIVE" => "Y",
        "SORT" => 600,
    ]);
    if (!$pid) {
        echo "СТОП: свойство не создано: ", $ibp->LAST_ERROR, "\n";
        return;
    }
    echo "свойство BTN_TEXT создано, ID $pid\n";
}

$done = [];
foreach ($D["files"] as $f) {
    $p = $root . $f["path"];
    if (md5_file($p) === $f["md5"]) {
        continue;
    }
    $done[] = $f;
    $data = base64_decode($f["b64"]);
    $ok = file_put_contents($p, $data, LOCK_EX) === strlen($data);
    clearstatcache(true, $p);
    if (function_exists("opcache_invalidate")) {
        @opcache_invalidate($p, true);
    }
    if (!$ok || md5_file($p) !== $f["md5"]) {
        echo "ОШИБКА записи {$f["path"]} — возвращаю всё\n";
        $restore($done);
        return;
    }
    echo "записан {$f["path"]}\n";
}
BXClearCache(true, "/s1/");
echo "кеш /s1/ сброшен\nOK\n";
