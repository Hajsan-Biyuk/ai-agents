<?php
// Прочитать файлы шаблона и главной (только чтение), base64 по одному.
$r = $_SERVER["DOCUMENT_ROOT"];
$t = $r . "/bitrix/templates/eshop_bootstrap_v4";
echo "== template root\n";
foreach (scandir($t) as $f) {
    if ($f[0] !== ".") {
        echo $f . (is_dir("$t/$f") ? "/" : " " . filesize("$t/$f")) . "\n";
    }
}
foreach (
    [
        "/index.php",
        "/bitrix/templates/eshop_bootstrap_v4/header.php",
        "/bitrix/templates/eshop_bootstrap_v4/footer.php",
        "/bitrix/php_interface/init.php",
        "/.htaccess",
        "/bitrix/.settings.php",
    ]
    as $f
) {
    if ($f === "/bitrix/.settings.php") {
        continue; // пароли БД — не читаем
    }
    echo "\n@@FILE $f\n" .
        base64_encode((string) @file_get_contents($r . $f)) .
        "\n";
}
