<?php
// Фото подарочных корзин и гриссини (каталог ИБ 4). Запускает deploy.py (подставляет данные в KWDATA), режимы dry / apply / rollback.
// Галерея карточки = свойство MORE_PHOTO (ADD_PICT_PROP), основное фото в неё не добавляется (ADD_DETAIL_TO_SLIDER пуст):
// один снимок — только PREVIEW/DETAIL; два — ещё оба в MORE_PHOTO по порядку, как делает 1С.
\Bitrix\Main\Loader::includeModule("iblock");
$data = json_decode(
    <<<'KWDATA'
    __DATA__
    KWDATA
    ,
    true,
);
if (!in_array($data["mode"] ?? "", ["dry", "apply", "rollback"], true)) {
    exit("!! данные не разобраны: " . json_last_error_msg() . "\n");
}
$mode = $data["mode"];
$tmp = CTempFile::GetDirectoryName(); // удаляется сам в конце скрипта

$file = function ($key, $name) use ($data, $tmp) {
    $bin = base64_decode($data["images"][$key]["b64"]);
    if (md5($bin) !== $data["images"][$key]["md5"]) {
        throw new Exception("md5 не сошёлся: $key");
    }
    $path = $tmp . uniqid("", true) . "/" . $name;
    CheckDirPath($path);
    file_put_contents($path, $bin);
    $info = @getimagesize($path);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
        throw new Exception("не картинка: $key");
    }
    return CFile::MakeFileArray($path);
};
$state = function ($id) {
    $e = CIBlockElement::GetList([], ["IBLOCK_ID" => 4, "ID" => $id, "CHECK_PERMISSIONS" => "N"], false, false, [
        "ID",
        "CODE",
        "PREVIEW_PICTURE",
        "DETAIL_PICTURE",
    ])->Fetch();
    if ($e) {
        $e["MORE"] = [];
        $pv = CIBlockElement::GetProperty(4, $id, ["sort" => "asc", "id" => "asc"], ["CODE" => "MORE_PHOTO"]);
        while ($p = $pv->Fetch()) {
            if ($p["VALUE"]) {
                $e["MORE"][$p["PROPERTY_VALUE_ID"]] = (int) $p["VALUE"];
            }
        }
    }
    return $e;
};
$show = function ($fid) {
    $f = $fid ? CFile::GetFileArray($fid) : null;
    return $f ? "#$fid {$f["SRC"]} {$f["WIDTH"]}x{$f["HEIGHT"]} " . round($f["FILE_SIZE"] / 1024) . "КБ" : "-";
};
$print = function ($e) use ($show) {
    echo "   preview: " . $show($e["PREVIEW_PICTURE"]) . "\n   detail:  " . $show($e["DETAIL_PICTURE"]) . "\n";
    foreach ($e["MORE"] as $fid) {
        echo "   MORE_PHOTO: " . $show($fid) . "\n";
    }
};

$el = new CIBlockElement();
$errors = 0;
echo "== режим $mode\n";
try {
    foreach ($data["items"] as $it) {
        $e = $state($it["id"]);
        echo "#{$it["id"]} {$it["code"]}\n";
        if (!$e || $e["CODE"] !== $it["code"]) {
            echo "   !! товар не найден или другой символьный код — пропуск\n";
            $errors++;
            continue;
        }
        $want = $mode === "rollback" ? $it["after"] : $it["before"];
        $now = ["preview" => (int) $e["PREVIEW_PICTURE"], "detail" => (int) $e["DETAIL_PICTURE"], "more" => count($e["MORE"])];
        // rollback: товар должен быть в состоянии «после установки» (сколько фото), id файлов заранее неизвестны
        $match = $mode === "rollback" ? $now["preview"] && $now["detail"] && $now["more"] === $want["more"] : $now === $want;
        if (!$match) {
            echo "   !! состояние не то, что ожидали (" . json_encode($now) . " vs " . json_encode($want) . ") — пропуск\n";
            $print($e);
            $errors++;
            continue;
        }
        if ($mode === "dry") {
            foreach ($it["photos"] as $i => $key) {
                $f = $file($key, "check.jpg");
                echo "   будет: $key " . getimagesize($f["tmp_name"])[0] . "x" . getimagesize($f["tmp_name"])[1] . ($i ? " (в галерею)" : " (основное)") . "\n";
            }
            continue;
        }
        if ($mode === "rollback") {
            $restore = $it["restore"] ?? null;
            $fields = $restore
                ? ["PREVIEW_PICTURE" => $file($restore, $it["code"] . ".png"), "DETAIL_PICTURE" => $file($restore, $it["code"] . ".png")]
                : ["PREVIEW_PICTURE" => ["del" => "Y"], "DETAIL_PICTURE" => ["del" => "Y"]];
            if ($e["MORE"]) {
                $del = [];
                foreach (array_keys($e["MORE"]) as $vid) {
                    $del[$vid] = ["VALUE" => ["del" => "Y"]];
                }
                CIBlockElement::SetPropertyValueCode($it["id"], "MORE_PHOTO", $del);
            }
        } else {
            $main = $it["photos"][0];
            $fields = ["PREVIEW_PICTURE" => $file($main, $it["code"] . ".jpg"), "DETAIL_PICTURE" => $file($main, $it["code"] . ".jpg")];
        }
        if (!$el->Update($it["id"], $fields, false, false)) {
            echo "   !! Update: {$el->LAST_ERROR}\n";
            $errors++;
            continue;
        }
        if ($mode === "apply" && count($it["photos"]) > 1) {
            $vals = [];
            foreach ($it["photos"] as $i => $key) {
                $vals["n$i"] = ["VALUE" => $file($key, $it["code"] . ($i ? "-" . ($i + 1) : "") . ".jpg"), "DESCRIPTION" => ""];
            }
            CIBlockElement::SetPropertyValuesEx($it["id"], 4, ["MORE_PHOTO" => $vals]);
        }
        $print($state($it["id"]));
    }
} catch (Exception $ex) {
    echo "!! " . $ex->getMessage() . "\n";
    $errors++;
}
if ($mode !== "dry") {
    CIBlock::clearIblockTagCache(4);
    BXClearCache(true, "/s1/");
    echo "кеш компонентов /s1/ очищен\n";
}
echo $errors ? "ОШИБОК: $errors\n" : "OK\n";
