<?php
// Разовый установщик Telegram-заявок krasnikovwine.ru, запускает deploy.py. __DATA__ — base64 JSON.
// init.php и ajax.php правятся на сервере точечно (в init.php ключ SMS — целиком через git не возим).
$d = json_decode(base64_decode("__DATA__"), true);
$root = $_SERVER["DOCUMENT_ROOT"];
$bak = $root . "/bitrix/php_interface/include/kw_tg_backup_20261216"; // /bitrix/php_interface закрыт из веба (403)
$INIT = "/bitrix/php_interface/init.php";
$AJAX = "/bitrix/tools/ajax.php";
$LEAD = "/include/kw-telegram-lead.php";
$fail = function ($m) {
    echo "STOP: $m\n";
    exit();
};
$parse = function ($path, $code) use ($fail) {
    try {
        token_get_all($code, TOKEN_PARSE);
    } catch (\ParseError $e) {
        $fail("синтаксис $path: " . $e->getMessage());
    }
};

$write = [];
foreach ($d["files"] as $f) {
    $abs = $root . $f["path"];
    $data = base64_decode($f["b64"]);
    if (md5($data) !== $f["md5"]) {
        $fail("битый файл {$f["path"]}");
    }
    $cur = file_exists($abs) ? md5_file($abs) : null;
    if ($cur === $f["md5"]) {
        echo "уже залит {$f["path"]}\n";
        continue;
    }
    if ($cur !== $f["orig"]) {
        $fail("{$f["path"]} на сайте не тот, что ждали (md5 " . var_export($cur, true) . ")");
    }
    if (substr($f["path"], -4) === ".php") {
        $parse($f["path"], $data);
    }
    $write[$f["path"]] = $data;
}

$code = file_get_contents($root . $INIT);
if (strpos($code, "kw_tg.php") === false) {
    if (md5($code) !== $d["init_md5"]) {
        $fail("init.php изменился (md5 " . md5($code) . ")");
    }
    $p = strrpos($code, "?>");
    if ($p === false || trim(substr($code, $p + 2)) !== "") {
        $fail("init.php: нет ?> в конце файла");
    }
    $new = substr($code, 0, $p) . $d["init_add"] . substr($code, $p);
    $parse($INIT, $new);
    $write[$INIT] = $new;
} else {
    echo "уже залит $INIT\n";
}

$code = file_get_contents($root . $AJAX);
if (strpos($code, "KwTg::form") === false) {
    if (md5($code) !== $d["ajax_md5"]) {
        $fail("ajax.php изменился (md5 " . md5($code) . ")");
    }
    $anchor = "\$form_title = \$form_param['form-title'];";
    if (substr_count($code, $anchor) !== 1) {
        $fail("ajax.php: якорь не найден или не один");
    }
    $new = str_replace($anchor, $anchor . $d["ajax_add"], $code);
    $parse($AJAX, $new);
    $write[$AJAX] = $new;
} else {
    echo "уже залит $AJAX\n";
}

$lead = file_exists($root . $LEAD) ? file_get_contents($root . $LEAD) : false;
$token = \Bitrix\Main\Config\Option::get("krasnikov.tg", "tg_token", "");
$chat = \Bitrix\Main\Config\Option::get("krasnikov.tg", "tg_chat", "");
if ($lead !== false) {
    if (!preg_match('~\$token\s*=\s*\'([^\']+)\'~', $lead, $m) || !preg_match('~\$chatId\s*=\s*\'(-?\d+)\'~', $lead, $c)) {
        $fail("kw-telegram-lead.php: не нашёл токен/чат");
    }
    $token = $m[1];
    $chat = $c[1];
}
if ($token === "" || $chat === "") {
    $fail("нет токена/чата Telegram");
}

foreach ($write as $p => $data) {
    echo "запишу $p (" . strlen($data) . " байт)\n";
}
echo $lead !== false ? "удалю $LEAD (токен → b_option krasnikov.tg), чат $chat\n" : "$LEAD уже нет\n";
if ($d["dry"]) {
    $fail("dry-run, ничего не записано");
}

if (!is_dir($bak) && !mkdir($bak, 0755, true)) {
    $fail("не создал $bak");
}
$saved = [];
foreach ($write as $p => $data) {
    $saved[$p] = file_exists($root . $p) ? file_get_contents($root . $p) : null;
    if ($saved[$p] !== null) {
        file_put_contents($bak . "/" . str_replace("/", "__", trim($p, "/")), $saved[$p]);
    }
}
if ($lead !== false) {
    file_put_contents($bak . "/include__kw-telegram-lead.php", $lead);
}
$rollback = function () use (&$saved, $root, $lead, $LEAD) {
    foreach ($saved as $p => $s) {
        if ($s === null) {
            @unlink($root . $p);
        } else {
            file_put_contents($root . $p, $s);
        }
    }
    if ($lead !== false && !file_exists($root . $LEAD)) {
        file_put_contents($root . $LEAD, $lead);
    }
    if (function_exists("opcache_reset")) {
        opcache_reset();
    }
};

foreach ($write as $p => $data) {
    if (file_put_contents($root . $p, $data) === false || md5_file($root . $p) !== md5($data)) {
        $rollback();
        $fail("не записан $p, ВСЁ ОТКАЧЕНО");
    }
}
\Bitrix\Main\Config\Option::set("krasnikov.tg", "tg_token", $token);
\Bitrix\Main\Config\Option::set("krasnikov.tg", "tg_chat", $chat);
if ($lead !== false) {
    unlink($root . $LEAD);
}
if (function_exists("opcache_reset")) {
    opcache_reset();
}

$ok = true;
$checks = [
    "/?tgcheck=" . time() => "/js/app.js",
    "/personal/order/make/" => "",
    "/bitrix/tools/ajax.php" => "",
    "/bitrix/templates/eshop_bootstrap_v4/js/app.js?tgcheck=" . time() => "tz_src",
];
foreach ($checks as $url => $must) {
    $http = new \Bitrix\Main\Web\HttpClient(["socketTimeout" => 30, "streamTimeout" => 30]);
    $html = (string) $http->get("https://krasnikovwine.ru" . $url);
    $good =
        $http->getStatus() == 200 &&
        ($must === "" || strpos($html, $must) !== false) &&
        !preg_match("~Fatal error|Parse error|<b>Warning</b>~", $html);
    echo "check $url → ", $http->getStatus(), " ", strlen($html), " байт ", $good ? "ok" : "ПЛОХО", "\n";
    $ok = $ok && $good;
}
$http = new \Bitrix\Main\Web\HttpClient(["socketTimeout" => 30, "streamTimeout" => 30]);
$http->get("https://krasnikovwine.ru" . $LEAD);
echo "check $LEAD → ", $http->getStatus(), "\n";
if (!$ok) {
    $rollback();
    $fail("проверка не прошла — ВСЁ ОТКАЧЕНО");
}
echo "DONE, копии до правки: /bitrix/php_interface/include/kw_tg_backup_20261216/\n";
