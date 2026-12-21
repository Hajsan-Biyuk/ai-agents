<?php
// Разведка под страницу «Спасибо» krasnikovwine.ru — только чтение. Запуск: run_php_once.py .env.krasnikovwine /include recon.php
$root = $_SERVER["DOCUMENT_ROOT"];
$mask = function ($s) {
    // ключи/токены в выводе не светим
    return preg_replace('~([A-Za-z0-9_\-:]{28,})~', "***", $s);
};
echo "== ajax.php md5 " . md5_file($root . "/bitrix/tools/ajax.php") . "\n";
echo $mask(file_get_contents($root . "/bitrix/tools/ajax.php")) . "\n";
foreach (["/spasibo", "/spasibo/index.php", "/about/guaranty/index.php", "/about/guaranty/.section.php", "/404.php", "/robots.txt", "/.htaccess"] as $p) {
    echo "== $p exists=" . (file_exists($root . $p) ? "Y md5 " . (is_file($root . $p) ? md5_file($root . $p) : "dir") : "N") . "\n";
}
foreach (["/about/guaranty/index.php", "/404.php", "/robots.txt"] as $p) {
    if (is_file($root . $p)) {
        echo "---- $p\n" . $mask(file_get_contents($root . $p)) . "\n";
    }
}
echo "== header.php: robots/ShowHead/metrika\n";
foreach (file($root . "/bitrix/templates/eshop_bootstrap_v4/header.php") as $i => $l) {
    if (preg_match('~ShowHead|ShowMeta|robots|ym\(|metrika|ShowTitle|h1~i', $l)) {
        echo $i + 1 . ": " . $mask(trim($l)) . "\n";
    }
}
echo "== footer.php: metrika\n";
foreach (file($root . "/bitrix/templates/eshop_bootstrap_v4/footer.php") as $i => $l) {
    if (preg_match('~ym\(|metrika|reachGoal~i', $l)) {
        echo $i + 1 . ": " . $mask(trim($l)) . "\n";
    }
}
echo "== sitemap settings\n";
if (\Bitrix\Main\Loader::includeModule("seo")) {
    $r = \Bitrix\Seo\SitemapTable::getList(["select" => ["ID", "NAME", "ACTIVE", "DATE_RUN", "SETTINGS"]]);
    while ($s = $r->fetch()) {
        $set = unserialize($s["SETTINGS"], ["allowed_classes" => false]);
        echo "#{$s["ID"]} {$s["NAME"]} active={$s["ACTIVE"]} run={$s["DATE_RUN"]} auto=" . var_export($set["FILE_MASK"] ?? null, true) . " dirs=" . json_encode(array_keys(array_filter($set["DIR"] ?? []))) . "\n";
    }
}
echo "== urlrewrite spasibo: " . (strpos((string) @file_get_contents($root . "/urlrewrite.php"), "spasibo") !== false ? "есть" : "нет") . "\n";
echo "== security filter: " . \Bitrix\Main\Config\Option::get("security", "filter", "?") . "\n";
