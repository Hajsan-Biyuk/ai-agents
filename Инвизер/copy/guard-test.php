<?php
// php guard-test.php: вырезает счётчик, меняет адрес, остальное не трогает
define("ABSPATH", 1);
function get_option() { return "https://invizer.sheer82.ru"; }
function wp_parse_url($u, $c) { return parse_url($u, $c); }
$f = [];
function add_filter($h, $cb = null) { global $f; $f[$h] = $cb; }
function add_action() {}
class WP_Error {}
require __DIR__ . "/inv-test-guard.php";
$big = '<script>var a="' . str_repeat("данные<", 90000) . '"</script>';
$m = "<script>x('https://mc.yandex.ru/metrika/tag.js');ym(1)</script>";
$n = '<noscript><img src="https://mc.yandex.ru/watch/1"></noscript>';
$ok = inv_test_guard_html("<p>а</p>$big$m<p>б</p>$n<img src=\"http://invizer.ru/a.webp\"><a href=\"https://invizer.ru/x/\">info@invizer.ru</a>")
    === "<p>а</p>$big<p>б</p><img src=\"https://invizer.sheer82.ru/a.webp\"><a href=\"https://invizer.sheer82.ru/x/\">info@invizer.ru</a>";
$h = $f["pre_http_request"];
foreach (["https://api.telegram.org/bot", "https://platform-api.max.ru/messages", "https://wordpress.org.evil.ru/", "https://yandex.com/indexnow", "https://invizer.ru/"] as $u) {
    $ok = $ok && $h(false, [], $u) instanceof WP_Error;
}
foreach (["https://api.wordpress.org/x", "https://invizer.sheer82.ru/wp-cron.php"] as $u) {
    $ok = $ok && $h(false, [], $u) === false;
}
echo $ok ? "ок\n" : "ОШИБКА\n";
exit($ok ? 0 : 1);
