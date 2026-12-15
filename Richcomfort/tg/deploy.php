<?php
// Разовый установщик Telegram-заявок, запускает deploy.py. __DATA__ — base64 JSON.
$d = json_decode(base64_decode("__DATA__"), true);
$root = $_SERVER["DOCUMENT_ROOT"];
$fail = function ($m) {
    echo "STOP: $m\n";
    exit();
};

foreach ($d["files"] as $f) {
    $data = base64_decode($f["b64"]);
    if (md5($data) !== $f["md5"]) {
        $fail("битый файл {$f["path"]}");
    }
    $abs = $root . $f["path"];
    if (file_exists($abs) && md5_file($abs) !== $f["md5"]) {
        $fail("{$f["path"]} уже есть на сайте и отличается — сверить вручную");
    }
    if (substr($f["path"], -4) === ".php") {
        try {
            token_get_all($data, TOKEN_PARSE);
        } catch (\ParseError $e) {
            $fail("синтаксис {$f["path"]}: " . $e->getMessage());
        }
    }
    echo "ok {$f["path"]}\n";
}
if ($d["dry"]) {
    $fail("dry-run, ничего не записано");
}

$created = [];
$undo = function () use (&$created) {
    foreach ($created as $p) {
        @unlink($p);
    }
    if (function_exists("opcache_reset")) {
        opcache_reset();
    }
};
foreach ($d["files"] as $f) {
    $abs = $root . $f["path"];
    if (file_exists($abs)) {
        continue; // тот же md5 — уже залит
    }
    if (!is_dir(dirname($abs))) {
        mkdir(dirname($abs), 0755, true);
    }
    $created[] = $abs;
    if (
        file_put_contents($abs, base64_decode($f["b64"])) === false ||
        md5_file($abs) !== $f["md5"]
    ) {
        $undo();
        $fail("не записан {$f["path"]}, откат");
    }
}
\Bitrix\Main\Config\Option::set("richcomfort.tg", "tg_token", $d["token"]);
\Bitrix\Main\Config\Option::set("richcomfort.tg", "tg_chat", $d["chat"]);
if (function_exists("opcache_reset")) {
    opcache_reset();
}
// Композит отдаёт старый HTML — без сброса source.js появится не сразу.
\Bitrix\Main\Composite\Page::getInstance()->deleteAll();

$http = new \Bitrix\Main\Web\HttpClient([
    "socketTimeout" => 30,
    "streamTimeout" => 30,
]);
$html = (string) $http->get("https://richcomfort.ru/?tgcheck=" . time());
$has = strpos($html, "/local/js/source.js") !== false;
echo "check / → ",
    $http->getStatus(),
    " ",
    strlen($html),
    " байт, source.js: ",
    $has ? "да" : "нет",
    "\n";
if (
    $http->getStatus() != 200 ||
    !$has ||
    preg_match("~Fatal error|Parse error|<b>Warning</b>~", $html)
) {
    $undo();
    $fail("главная не прошла проверку — новые файлы удалены");
}
echo "DONE\n";
