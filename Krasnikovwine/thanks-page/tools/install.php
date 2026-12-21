<?php
// Разовый установщик страницы «Спасибо» krasnikovwine.ru, запускает deploy.py. __DATA__ — base64 JSON {mode, page_b64, page_md5}.
// /spasibo/index.php (бридж корень не пишет) + /spasibo исключён из карты сайта #1 (noindex-страница не нужна в sitemap).
$d = json_decode(base64_decode("__DATA__"), true);
$root = $_SERVER["DOCUMENT_ROOT"];
$bak = $root . "/bitrix/php_interface/include/kw_thanks_backup_20261221"; // /bitrix/php_interface закрыт из веба
$DIR = "/spasibo";
$PAGE = $DIR . "/index.php";
$fail = function ($m) {
    echo "STOP: $m\n";
    exit();
};

$data = base64_decode($d["page_b64"]);
if (md5($data) !== $d["page_md5"]) {
    $fail("битый файл страницы");
}
try {
    token_get_all($data, TOKEN_PARSE);
} catch (\ParseError $e) {
    $fail("синтаксис $PAGE: " . $e->getMessage());
}
if (!\Bitrix\Main\Loader::includeModule("seo")) {
    $fail("нет модуля seo");
}
$sm = \Bitrix\Seo\SitemapTable::getById(1)->fetch();
if (!$sm) {
    $fail("нет карты сайта #1");
}
$set = unserialize($sm["SETTINGS"], ["allowed_classes" => false]);
if (!is_array($set) || !isset($set["DIR"]) || !is_array($set["DIR"])) {
    $fail("настройки карты сайта не те, что ждали");
}

$cur = file_exists($root . $PAGE) ? md5_file($root . $PAGE) : null;
echo "карта DIR: " . json_encode($set["DIR"], JSON_UNESCAPED_SLASHES) . "\n";
echo "страница: " . ($cur === null ? "нет" : ($cur === $d["page_md5"] ? "уже залита" : "ДРУГАЯ, md5 $cur")) . "\n";
echo "карта $DIR: " . var_export(isset($set["DIR"][$DIR]) ? $set["DIR"][$DIR] : null, true) . "\n";

if ($d["mode"] === "dry") {
    $fail("dry-run, ничего не записано");
}

if ($d["mode"] === "rollback") {
    if ($cur === $d["page_md5"]) {
        unlink($root . $PAGE);
        @rmdir($root . $DIR);
        echo "удалил $PAGE\n";
    } elseif ($cur !== null) {
        echo "$PAGE не наш — не трогаю\n";
    }
    if (is_file($bak . "/sitemap1_settings.txt")) {
        \Bitrix\Seo\SitemapTable::update(1, ["SETTINGS" => file_get_contents($bak . "/sitemap1_settings.txt")]);
        echo "карта: настройки возвращены\n";
    }
    exit("OK rollback\n");
}

if ($cur !== null && $cur !== $d["page_md5"]) {
    $fail("на сайте уже есть другой $PAGE — не трогаю");
}
if (!is_dir($bak) && !mkdir($bak, 0755, true)) {
    $fail("не создал $bak");
}
if (!is_file($bak . "/sitemap1_settings.txt")) {
    file_put_contents($bak . "/sitemap1_settings.txt", $sm["SETTINGS"]);
}
if ($cur === null) {
    if (!is_dir($root . $DIR) && !mkdir($root . $DIR, 0755)) {
        $fail("не создал $DIR");
    }
    if (file_put_contents($root . $PAGE, $data) === false || md5_file($root . $PAGE) !== $d["page_md5"]) {
        @unlink($root . $PAGE);
        @rmdir($root . $DIR);
        $fail("не записал $PAGE, убрал");
    }
    echo "записал $PAGE\n";
}
if (!isset($set["DIR"][$DIR]) || $set["DIR"][$DIR] !== "N") {
    $set["DIR"][$DIR] = "N";
    $r = \Bitrix\Seo\SitemapTable::update(1, ["SETTINGS" => serialize($set)]);
    if (!$r->isSuccess()) {
        $fail("карта: " . implode("; ", $r->getErrorMessages()));
    }
    echo "карта: $DIR исключён\n";
}
echo "OK\n";
