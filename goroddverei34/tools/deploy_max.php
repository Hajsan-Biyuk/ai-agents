<?php
// Разовый установщик (запускает deploy_max.py через run_php_once). __DATA__ — base64 JSON.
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
    $now = file_exists($abs) ? md5_file($abs) : null;
    if (
        $now !== null &&
        !in_array(
            $now,
            [$f["md5"], $f["orig_md5"], $f["prev_md5"] ?? null],
            true,
        )
    ) {
        $fail("{$f["path"]} на сайте изменён (md5 $now) — сверить вручную");
    }
    if ($now === null && $f["orig_md5"] !== null) {
        $fail("{$f["path"]} пропал с сайта");
    }
    if (substr($f["path"], -4) === ".php") {
        try {
            token_get_all($data, TOKEN_PARSE);
        } catch (\ParseError $e) {
            $fail("синтаксис {$f["path"]}: " . $e->getMessage());
        }
    }
    echo "ok {$f["path"]}", $now === $f["md5"] ? " (уже залит)" : "", "\n";
}
if ($d["dry"]) {
    $fail("dry-run, ничего не записано");
}

$undo = [];
$rollback = function () use (&$undo) {
    foreach (array_reverse($undo) as $u) {
        $u();
    }
    if (function_exists("opcache_reset")) {
        opcache_reset();
    }
};
foreach ($d["files"] as $f) {
    $abs = $root . $f["path"];
    if (file_exists($abs) && md5_file($abs) === $f["md5"]) {
        continue;
    }
    // откат — к тому, что было на сайте перед этим запуском
    $before = file_exists($abs) ? file_get_contents($abs) : null;
    if ($before === null && !is_dir(dirname($abs))) {
        mkdir(dirname($abs), 0755, true);
    }
    $undo[] = function () use ($abs, $before) {
        if ($before === null) {
            @unlink($abs);
        } else {
            file_put_contents($abs, $before);
        }
    };
    if (
        file_put_contents($abs, base64_decode($f["b64"])) === false ||
        md5_file($abs) !== $f["md5"]
    ) {
        $rollback();
        $fail("не записан {$f["path"]}, откат");
    }
    echo "write {$f["path"]}\n";
}
if (function_exists("opcache_reset")) {
    opcache_reset();
}

$get = function ($url, $ua = "") {
    $http = new \Bitrix\Main\Web\HttpClient([
        "socketTimeout" => 30,
        "streamTimeout" => 30,
    ]);
    if ($ua !== "") {
        $http->setHeader("User-Agent", $ua);
    }
    $html = (string) $http->get($url);
    return [(int) $http->getStatus(), $html];
};
$bad = "~Fatal error|Parse error|<b>Warning</b>|<b>Notice</b>~";
$t = time();
[$s1, $h1] = $get("https://goroddverei34.ru/?gdcheck=$t");
[$s2, $h2] = $get("https://goroddverei34.ru/thanks/index.php?gdcheck=$t");
[$s3, $h3] = $get(
    "https://goroddverei34.ru/?gdcheck=m$t",
    "Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148",
);
echo "/ → $s1, ",
    strlen($h1),
    " байт, source.js: ",
    strpos($h1, "/local/js/source.js") !== false ? "да" : "нет",
    "\n";
echo "/ (телефон) → $s3, source.js: ",
    strpos($h3, "/local/js/source.js") !== false ? "да" : "нет",
    "\n";
echo "/thanks/ → $s2, блок: ",
    strpos($h2, "gd-thanks__btns") !== false ? "да" : "нет",
    ", noindex: ",
    preg_match('~<meta name="robots" content="noindex~', $h2) ? "да" : "нет",
    "\n";
$extraBad = false;
if (($d["set"] ?? "") === "thanks") {
    // чужой заказ (не из этой сессии) — обычное «Спасибо» без состава; /order/ с номером живая
    [$s4, $h4] = $get("https://goroddverei34.ru/thanks/?order=26&gdcheck=$t");
    [$s5, $h5] = $get("https://goroddverei34.ru/order/?ORDER_ID=26&gdcheck=$t");
    [$s6] = $get("https://goroddverei34.ru/local/js/gd-thanks.js?gdcheck=$t");
    $js =
        strpos($h1, "/local/js/gd-thanks.js") !== false &&
        strpos($h3, "/local/js/gd-thanks.js") !== false;
    echo "gd-thanks.js на / и телефоне: ", $js ? "да" : "нет", ", файл → $s6\n";
    echo "/thanks/?order=26 (чужая сессия) → $s4, состав скрыт: ",
        strpos($h4, 'class="gd-thanks__order"') === false ? "да" : "НЕТ",
        "\n";
    echo "/order/?ORDER_ID=26 → $s5\n";
    $extraBad =
        !$js ||
        $s6 != 200 ||
        $s4 != 200 ||
        $s5 != 200 ||
        strpos($h4, 'class="gd-thanks__order"') !== false ||
        strpos($h4, "gd-thanks__btns") === false ||
        preg_match($bad, $h4 . $h5);
}
if (($d["set"] ?? "") === "forms") {
    $mob =
        "Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148";
    [$f1, $g1] = $get("https://goroddverei34.ru/ajax/form.php?id=15&gdcheck=$t");
    [$f2, $g2] = $get(
        "https://goroddverei34.ru/ajax/form.php?id=15&gdcheck=m$t",
        $mob,
    );
    [$f3] = $get("https://goroddverei34.ru/local/js/gd-order-consent.js?gdcheck=$t");
    $box = function ($h) {
        return strpos($h, 'id="licenses_popup_15"') !== false &&
            strpos($h, "form-checkbox__input--visible") !== false &&
            strpos($h, 'checked name="licenses_popup"') === false;
    };
    $dev = strpos($h1 . $h3, "tsikaloilya") !== false;
    echo "форма звонка → $f1, галочка видимая и пустая: ",
        $box($g1) ? "да" : "НЕТ",
        "; телефон → $f2: ",
        $box($g2) ? "да" : "НЕТ",
        "\n";
    echo "gd-order-consent.js → $f3; ссылка разработчика в подвале: ",
        $dev ? "ЕСТЬ" : "нет",
        "\n";
    $extraBad =
        $f1 != 200 ||
        $f2 != 200 ||
        $f3 != 200 ||
        !$box($g1) ||
        !$box($g2) ||
        $dev ||
        preg_match($bad, $g1 . $g2);
}
if (($d["set"] ?? "") === "legal") {
    $inn = "343533623470";
    $consent = "/soglasie-na-obrabotku-personalnyh-dannyh/";
    [$s7, $h7] = $get("https://goroddverei34.ru/privacy-policy/?gdcheck=$t");
    [$s8, $h8] = $get("https://goroddverei34.ru$consent?gdcheck=$t");
    $http = new \Bitrix\Main\Web\HttpClient([
        "redirect" => false,
        "socketTimeout" => 30,
        "streamTimeout" => 30,
    ]);
    $http->get(
        "https://goroddverei34.ru/include/licenses_detail.php?gdcheck=$t",
    );
    $s9 = (int) $http->getStatus();
    $loc = (string) $http->getHeaders()->get("Location");
    $has = function ($h, $list) {
        foreach ($list as $n) {
            if (strpos($h, $n) === false) {
                return "нет «" . $n . "»";
            }
        }
        return "да";
    };
    $c7 = $has($h7, [$inn, 'href="' . $consent . '"']);
    $c8 = $has($h8, [$inn, 'href="/privacy-policy/"']);
    $c1 = $has($h1, [
        "(ИНН $inn)",
        "ИНН $inn, ОГРНИП",
        'href="/privacy-policy/"',
        'href="' . $consent . '"',
    ]);
    $h1n = [substr_count($h7, "<h1"), substr_count($h8, "<h1")];
    echo "/privacy-policy/ → $s7, ИНН и ссылка на согласие: $c7, h1: {$h1n[0]}\n";
    echo "$consent → $s8, ИНН и ссылка на политику: $c8, h1: {$h1n[1]}\n";
    echo "/include/licenses_detail.php → $s9 $loc\n";
    echo "/ галочка, подвал: $c1; телефон: ", $has($h3, ["(ИНН $inn)"]), "\n";
    $extraBad =
        $s7 != 200 ||
        $s8 != 200 ||
        $c7 !== "да" ||
        $c8 !== "да" ||
        $c1 !== "да" ||
        $h1n !== [1, 1] ||
        $s9 != 301 ||
        substr($loc, -16) !== "/privacy-policy/" ||
        preg_match($bad, $h7 . $h8);
}
if (
    $extraBad ||
    $s1 != 200 ||
    $s2 != 200 ||
    $s3 != 200 ||
    strpos($h1, "/local/js/source.js") === false ||
    strpos($h2, "gd-thanks__btns") === false ||
    preg_match($bad, $h1 . $h2 . $h3)
) {
    $rollback();
    $fail("проверка не прошла — всё возвращено как было");
}
echo "DONE\n";
