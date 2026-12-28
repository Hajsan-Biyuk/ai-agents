<?php
// Разовый установщик редизайна, запускает deploy.py. __DATA__ — base64 JSON.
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
    // на сайте должна лежать версия из последнего коммита (prev), уже новая или — у форка Аспро — оригинал из orig/;
    // иначе файл правили на сервере мимо git: не затирать, перенести правку в репо
    $known = array_filter([$f["md5"], $f["orig"], $f["prev"]]);
    if ($f["orig"] !== null && $cur === null) {
        $fail("{$f["path"]} пропал с сайта");
    }
    if ($cur !== null && !in_array($cur, $known, true)) {
        $fail("{$f["path"]} на сайте не совпадает с git (md5 $cur) — правили на сервере, сверить");
    }
    if (substr($f["path"], -4) === ".php") {
        try {
            token_get_all($data, TOKEN_PARSE);
        } catch (\ParseError $e) {
            $fail("синтаксис {$f["path"]}: " . $e->getMessage());
        }
    }
}
echo count($d["files"]), " файлов проверено\n";
if ($d["dry"]) {
    $fail("dry-run, ничего не записано");
}

$saved = [];
$created = [];
// opcache_reset() из этого запроса откладывается до его конца — сбрасываем файлы точечно
$inval = function ($p) {
    if (function_exists("opcache_invalidate") && substr($p, -4) === ".php") {
        opcache_invalidate($p, true);
    }
};
$undo = function () use (&$saved, &$created, $inval) {
    foreach ($saved as $p => $s) {
        file_put_contents($p, $s);
        $inval($p);
    }
    foreach (array_reverse($created) as $p) {
        $inval($p);
        is_dir($p) ? @rmdir($p) : @unlink($p);
    }
    \Bitrix\Main\Composite\Page::getInstance()->deleteAll();
};
$mkdir = function ($dir) use (&$mkdir, &$created) {
    if (is_dir($dir)) {
        return;
    }
    $mkdir(dirname($dir));
    mkdir($dir, 0755);
    $created[] = $dir;
};
$written = 0;
foreach ($d["files"] as $f) {
    $abs = $root . $f["path"];
    if (file_exists($abs) && md5_file($abs) === $f["md5"]) {
        continue;
    }
    if (file_exists($abs)) {
        $saved[$abs] = file_get_contents($abs);
    } else {
        $mkdir(dirname($abs));
        $created[] = $abs;
    }
    if (file_put_contents($abs, base64_decode($f["b64"])) === false || md5_file($abs) !== $f["md5"]) {
        $undo();
        $fail("не записан {$f["path"]}, откат");
    }
    $inval($abs);
    $written++;
}
echo "записано $written\n";
\Bitrix\Main\Composite\Page::getInstance()->deleteAll();
sleep(3); // revalidate_freq = 2

$errors = [];
foreach ($d["checks"] as $c) {
    $http = new \Bitrix\Main\Web\HttpClient([
        "socketTimeout" => 40,
        "streamTimeout" => 40,
        "redirect" => false,
    ]);
    $html = (string) $http->get("https://richcomfort.ru" . $c["path"]);
    $status = $http->getStatus();
    echo "check {$c["path"]} → $status, ", strlen($html), " байт\n";
    if ($status != 200) {
        $errors[] = "{$c["path"]}: статус $status";
    }
    if (preg_match("~Fatal error|Parse error|<b>Warning</b>|<b>Notice</b>~", $html)) {
        $errors[] = "{$c["path"]}: ошибка PHP на странице";
    }
    foreach ($c["has"] as $needle) {
        if (strpos($html, $needle) === false) {
            $errors[] = "{$c["path"]}: нет «{$needle}»";
        }
    }
    foreach ($c["not"] ?? [] as $needle) {
        if (strpos($html, $needle) !== false) {
            $errors[] = "{$c["path"]}: есть «{$needle}»";
        }
    }
    if (isset($c["h1"]) && ($n = preg_match_all("~<h1[\s>]~i", $html)) !== $c["h1"]) {
        $errors[] = "{$c["path"]}: h1 — $n";
    }
}
if ($errors) {
    echo implode("\n", $errors), "\n";
    $undo();
    $fail("проверка не пройдена — ВСЁ ОТКАЧЕНО");
}
echo "DONE\n";
