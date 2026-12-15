<?php
// Разовый установщик юр. страниц и плашки cookie, запускает deploy.py. __DATA__ — base64 JSON.
$d = json_decode(base64_decode("__DATA__"), true);
$root = $_SERVER["DOCUMENT_ROOT"];
$fail = function ($m) {
    echo "STOP: $m\n";
    exit();
};

foreach ($d["files"] as $f) {
    $abs = $root . $f["path"];
    $data = base64_decode($f["b64"]);
    if (md5($data) !== $f["md5"]) {
        $fail("битый файл {$f["path"]}");
    }
    $cur = file_exists($abs) ? md5_file($abs) : null;
    if ($cur !== null && $cur !== $f["md5"] && $cur !== $f["orig"]) {
        $fail("{$f["path"]} на сайте изменился (md5 $cur), сверить с копией");
    }
    if ($f["orig"] !== null && $cur === null) {
        $fail("{$f["path"]} пропал с сайта");
    }
    if (substr($f["path"], -4) === ".php") {
        try {
            token_get_all($data, TOKEN_PARSE);
        } catch (\ParseError $e) {
            $fail("синтаксис {$f["path"]}: " . $e->getMessage());
        }
    }
    echo $cur === $f["md5"] ? "уже залит " : "ok ", $f["path"], "\n";
}
if ($d["dry"]) {
    $fail("dry-run, ничего не записано");
}

$saved = [];
$created = [];
$optWas = \Bitrix\Main\Config\Option::get(
    "aspro.allcorp3",
    "LICENCE_CHECKED",
    "",
    "s1",
);
$undo = function () use (&$saved, &$created, $optWas) {
    foreach ($saved as $p => $s) {
        file_put_contents($p, $s);
    }
    foreach (array_reverse($created) as $p) {
        is_dir($p) ? @rmdir($p) : @unlink($p);
    }
    \Bitrix\Main\Config\Option::set(
        "aspro.allcorp3",
        "LICENCE_CHECKED",
        $optWas,
        "s1",
    );
    if (function_exists("opcache_reset")) {
        opcache_reset();
    }
    \Bitrix\Main\Composite\Page::getInstance()->deleteAll();
};
foreach ($d["files"] as $f) {
    $abs = $root . $f["path"];
    if (file_exists($abs) && md5_file($abs) === $f["md5"]) {
        continue;
    }
    if (file_exists($abs)) {
        $saved[$abs] = file_get_contents($abs);
    } else {
        if (!is_dir(dirname($abs))) {
            mkdir(dirname($abs), 0755, true);
            $created[] = dirname($abs);
        }
        $created[] = $abs;
    }
    if (
        file_put_contents($abs, base64_decode($f["b64"])) === false ||
        md5_file($abs) !== $f["md5"]
    ) {
        $undo();
        $fail("не записан {$f["path"]}, откат");
    }
}
// Заранее отмеченная галочка — не согласие по 152-ФЗ: посетитель отмечает сам.
\Bitrix\Main\Config\Option::set("aspro.allcorp3", "LICENCE_CHECKED", "N", "s1");
if (function_exists("opcache_reset")) {
    opcache_reset();
}
\Bitrix\Main\Composite\Page::getInstance()->deleteAll();

$errors = [];
$get = function ($path) use (&$errors) {
    $http = new \Bitrix\Main\Web\HttpClient([
        "socketTimeout" => 30,
        "streamTimeout" => 30,
        "redirect" => false,
    ]);
    $html = (string) $http->get("https://richcomfort.ru" . $path);
    if (preg_match("~Fatal error|Parse error|<b>Warning</b>~", $html)) {
        $errors[] = "$path: ошибка PHP на странице";
    }
    echo "check $path → ", $http->getStatus(), " ", strlen($html), " байт\n";
    return [$http->getStatus(), $html, $http];
};
foreach ($d["checks"] as $c) {
    [$status, $html, $http] = $get($c["path"]);
    if ($status != $c["status"]) {
        $errors[] = "{$c["path"]}: статус $status, ждали {$c["status"]}";
    }
    foreach ($c["has"] as $needle) {
        $hay =
            $c["status"] == 301
                ? (string) $http->getHeaders()->get("Location")
                : $html;
        if (strpos($hay, $needle) === false) {
            $errors[] = "{$c["path"]}: нет «{$needle}»";
        }
    }
    foreach ($c["not"] ?? [] as $needle) {
        if (strpos($html, $needle) !== false) {
            $errors[] = "{$c["path"]}: осталось «{$needle}»";
        }
    }
}
if ($errors) {
    echo implode("\n", $errors), "\n";
    $undo();
    $fail("проверка не пройдена — ВСЁ ОТКАЧЕНО");
}
echo "DONE\n";
