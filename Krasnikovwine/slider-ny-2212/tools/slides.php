<?php
// Разовый (run_php_once): НГ-замена слайдов главной krasnikovwine.ru, 22.12.2026. ИБ 5 «Слайдер».
// apply: 19121 «конфеты» и 19302 «Тепло в бокале» — новая картинка + название (ссылки прежние);
//        новый слайд Jägermeister Winter Edition на месте Оранжа (SORT как у 19079), Оранж 19079 — ACTIVE=N (не удалять).
//        Старые картинки перед заменой — копия в kw_slides_backup_20261222 (Битрикс удаляет старый файл при замене).
//        У 19121/19302 очищается MOBILE (картинка для телефонов, там была старая).
// dry: только проверки. rollback: старые картинки (анонс и MOBILE) и названия назад, Winter — N, Оранж — Y.
// Любое расхождение с ожидаемым состоянием (адрес/md5 старой картинки, ссылка) — стоп без изменений.
CModule::IncludeModule("iblock");
$D = json_decode(base64_decode("__DATA__"), true);
$mode = $D["mode"];
$root = $_SERVER["DOCUMENT_ROOT"];
$bak = $root . "/bitrix/php_interface/include/kw_slides_backup_20261222";
$el = new CIBlockElement();

function kw_get(array $filter)
{
    $e = CIBlockElement::GetList([], $filter + ["IBLOCK_ID" => 5, "CHECK_PERMISSIONS" => "N"], false, false, [
        "ID",
        "NAME",
        "CODE",
        "ACTIVE",
        "SORT",
        "PREVIEW_PICTURE",
        "PROPERTY_LINK",
        "PROPERTY_BTN_TEXT",
    ])->Fetch();
    if ($e) {
        $f = $e["PREVIEW_PICTURE"] ? CFile::GetFileArray($e["PREVIEW_PICTURE"]) : null;
        $e["SRC"] = $f ? $f["SRC"] : "";
        $e["ORIG"] = $f ? $f["ORIGINAL_NAME"] : "";
    }
    return $e ?: null; // Fetch() даёт false, kw_line ждёт ?array
}

function kw_file(string $data, string $name, string $mime): array
{
    $tmp = tempnam(sys_get_temp_dir(), "kws");
    file_put_contents($tmp, $data);
    $f = CFile::MakeFileArray($tmp, $mime);
    $f["name"] = $name;
    return [$f, $tmp];
}

function kw_line(?array $e): string
{
    return $e
        ? "{$e["ID"]} | {$e["ACTIVE"]} | sort {$e["SORT"]} | {$e["NAME"]} | {$e["SRC"]} ({$e["ORIG"]}) | {$e["PROPERTY_LINK_VALUE"]} | btn '{$e["PROPERTY_BTN_TEXT_VALUE"]}'"
        : "нет";
}

// --- проверки ---
$errors = [];
$state = [];
$off = kw_get(["ID" => $D["off"]["id"]]);
echo "Оранж: ", kw_line($off), "\n";
if (!$off || $off["SRC"] !== $D["off"]["src"] || $off["PROPERTY_LINK_VALUE"] !== $D["off"]["link"]) {
    $errors[] = "Оранж не в ожидаемом состоянии";
}
foreach ($D["replace"] as $r) {
    $e = kw_get(["ID" => $r["id"]]);
    echo "Замена: ", kw_line($e), "\n";
    $done = $e && $e["ORIG"] === $r["file"];
    $old = $e && $e["SRC"] === $r["src"] && md5_file($root . $e["SRC"]) === $r["md5"];
    if (!$e || $e["PROPERTY_LINK_VALUE"] !== $r["link"] || !($done || $old)) {
        $errors[] = "{$r["id"]} не в ожидаемом состоянии (картинка/md5/ссылка)";
    }
    $state[$r["id"]] = ["e" => $e, "done" => $done];
}
$new = kw_get(["=CODE" => $D["add"]["code"]]);
echo "Winter: ", kw_line($new), "\n";
$prod = CIBlockElement::GetList([], ["IBLOCK_ID" => 4, "=CODE" => $D["add"]["product_code"], "CHECK_PERMISSIONS" => "N"], false, false, [
    "ID",
    "NAME",
    "ACTIVE",
])->Fetch();
echo "Товар: ", $prod ? "{$prod["ID"]} | {$prod["ACTIVE"]} | {$prod["NAME"]}" : "не найден по CODE", "\n";
if (!$prod || $prod["ACTIVE"] !== "Y") {
    $errors[] = "товар Winter Edition не найден или неактивен";
}
if ($errors) {
    exit("СТОП, ничего не менял:\n- " . implode("\n- ", $errors) . "\n");
}
if ($mode === "dry") {
    exit("dry: проверки пройдены, ничего не менял\n");
}

if ($mode === "apply") {
    // копии старых картинок (не перезаписывать, если уже есть)
    if (!is_dir($bak) && !mkdir($bak, 0755, true)) {
        exit("СТОП: не создать $bak\n");
    }
    foreach ($D["replace"] as $r) {
        $e = $state[$r["id"]]["e"];
        if ($state[$r["id"]]["done"]) {
            continue;
        }
        $copy = "$bak/{$r["id"]}-" . basename($e["SRC"]);
        if (!is_file($copy) && !copy($root . $e["SRC"], $copy)) {
            exit("СТОП: не скопировать {$e["SRC"]}\n");
        }
        if (md5_file($copy) !== $r["md5"]) {
            exit("СТОП: копия $copy не совпала по md5\n");
        }
        if (!is_file("$copy.json")) {
            file_put_contents("$copy.json", json_encode(["name" => $e["NAME"], "orig" => $e["ORIG"], "src" => $e["SRC"]], JSON_UNESCAPED_UNICODE));
        }
        echo "копия {$r["id"]}: $copy\n";
    }
    // новый слайд до выключения Оранжа — в слайдере не будет «дыры»
    if (!$new) {
        [$f, $tmp] = kw_file(base64_decode($D["add"]["b64"]), $D["add"]["file"], "image/webp");
        $id = $el->Add([
            "IBLOCK_ID" => 5,
            "NAME" => $D["add"]["name"],
            "CODE" => $D["add"]["code"],
            "SORT" => (int) $off["SORT"],
            "ACTIVE" => "Y",
            "PREVIEW_PICTURE" => $f,
            "PROPERTY_VALUES" => ["LINK" => $D["add"]["link"]],
        ]);
        @unlink($tmp);
        if (!$id) {
            exit("СТОП: Winter не создан: {$el->LAST_ERROR}\n");
        }
        echo "Winter создан ID $id, sort {$off["SORT"]}\n";
    } elseif ($new["ACTIVE"] !== "Y") {
        echo "Winter {$new["ID"]} -> Y: ", $el->Update($new["ID"], ["ACTIVE" => "Y"]) ? "ok" : "FAIL " . $el->LAST_ERROR, "\n";
    }
    foreach ($D["replace"] as $r) {
        if ($state[$r["id"]]["done"]) {
            echo "{$r["id"]} уже заменён\n";
            continue;
        }
        [$f, $tmp] = kw_file(base64_decode($r["b64"]), $r["file"], "image/webp");
        $ok = $el->Update($r["id"], ["NAME" => $r["name"], "PREVIEW_PICTURE" => $f]);
        @unlink($tmp);
        echo "{$r["id"]} -> {$r["name"]}: ", $ok ? "ok" : "FAIL " . $el->LAST_ERROR, "\n";
    }
    // MOBILE: шаблон на телефонах берёт его вместо анонса, там старая картинка (тот же файл — md5 как у копии).
    // Пусто — телефоны видят новую картинку анонса, как у слайдов Кавалан/подарков/Winter.
    foreach ($D["replace"] as $r) {
        $m = CIBlockElement::GetProperty(5, $r["id"], [], ["CODE" => "MOBILE"])->Fetch();
        if (!$m || !$m["VALUE"]) {
            continue;
        }
        $mf = CFile::GetFileArray($m["VALUE"]);
        if (!$mf || md5_file($root . $mf["SRC"]) !== $r["md5"]) {
            echo "{$r["id"]} MOBILE {$m["VALUE"]} не совпал с копией — не трогаю\n";
            continue;
        }
        CIBlockElement::SetPropertyValuesEx($r["id"], 5, ["MOBILE" => ["VALUE" => ["del" => "Y"]]]);
        echo "{$r["id"]} MOBILE {$m["VALUE"]} ({$mf["SRC"]}) очищено\n";
    }
    if ($off["ACTIVE"] === "Y") {
        echo "Оранж {$off["ID"]} -> N: ", $el->Update($off["ID"], ["ACTIVE" => "N"]) ? "ok" : "FAIL " . $el->LAST_ERROR, "\n";
    }
}

if ($mode === "rollback") {
    foreach ($D["replace"] as $r) {
        if (!$state[$r["id"]]["done"]) {
            echo "{$r["id"]} не заменялся\n";
            continue;
        }
        $copy = glob("$bak/{$r["id"]}-*.json");
        $meta = $copy ? json_decode(file_get_contents($copy[0]), true) : null;
        $img = $copy ? substr($copy[0], 0, -5) : "";
        if (!$meta || !is_file($img) || md5_file($img) !== $r["md5"]) {
            echo "{$r["id"]}: нет копии в $bak — пропуск\n";
            continue;
        }
        $mime = str_ends_with($img, ".webp") ? "image/webp" : "image/jpeg";
        [$f, $tmp] = kw_file(file_get_contents($img), $meta["orig"] ?: basename($img), $mime);
        $ok = $el->Update($r["id"], ["NAME" => $meta["name"], "PREVIEW_PICTURE" => $f]);
        @unlink($tmp);
        echo "{$r["id"]} <- {$meta["name"]}: ", $ok ? "ok" : "FAIL " . $el->LAST_ERROR, "\n";
        $m = CIBlockElement::GetProperty(5, $r["id"], [], ["CODE" => "MOBILE"])->Fetch();
        if (!$m || !$m["VALUE"]) {
            [$f, $tmp] = kw_file(file_get_contents($img), $meta["orig"] ?: basename($img), $mime);
            CIBlockElement::SetPropertyValuesEx($r["id"], 5, ["MOBILE" => ["VALUE" => $f]]);
            @unlink($tmp);
            echo "{$r["id"]} MOBILE <- копия\n";
        }
    }
    if ($new && $new["ACTIVE"] === "Y") {
        echo "Winter {$new["ID"]} -> N: ", $el->Update($new["ID"], ["ACTIVE" => "N"]) ? "ok" : "FAIL " . $el->LAST_ERROR, "\n";
    }
    if ($off["ACTIVE"] !== "Y") {
        echo "Оранж {$off["ID"]} -> Y: ", $el->Update($off["ID"], ["ACTIVE" => "Y"]) ? "ok" : "FAIL " . $el->LAST_ERROR, "\n";
    }
}

BXClearCache(true, "/s1/");
echo "кеш /s1/ сброшен\nАктивные слайды по порядку показа:\n";
$r = CIBlockElement::GetList(["SORT" => "ASC", "ID" => "DESC"], ["IBLOCK_ID" => 5, "ACTIVE" => "Y", "CHECK_PERMISSIONS" => "N"], false, false, [
    "ID",
    "NAME",
    "SORT",
    "PREVIEW_PICTURE",
    "PROPERTY_LINK",
    "PROPERTY_BTN_TEXT",
]);
while ($e = $r->Fetch()) {
    $f = CFile::GetFileArray($e["PREVIEW_PICTURE"]);
    echo $e["ID"], " | sort ", $e["SORT"], " | ", $e["NAME"], " | ", $f["WIDTH"], "x", $f["HEIGHT"], " ", $f["SRC"], " | ", $e["PROPERTY_LINK_VALUE"], "\n";
}
