<?php
// Заглушки WP: выводит то, что sabona-speed.php добавит в страницу. Аргументы: путь к плагину, ID форм через запятую.
define('ABSPATH', '/tmp/');
$GLOBALS['hooks'] = [];
$GLOBALS['inline'] = [];
function add_action($h, $cb, $p = 10) { $GLOBALS['hooks'][$h][] = $cb; }
function add_filter($h, $cb, $p = 10) { $GLOBALS['hooks'][$h][] = $cb; }
function wp_add_inline_script($h, $code, $pos) { $GLOBALS['inline'][$h][$pos][] = $code; }
function wp_script_is($h, $l) { return true; }
function wp_json_encode($d, $o = 0) { return json_encode($d, $o); }
class Sabona_Schema { public $id; function __construct($id) { $this->id = $id; } function to_array() { return json_decode(file_get_contents("/tmp/sabona/html/schema-{$this->id}.json"), true); } }
class WPCF7_ContactForm { public static $cur; private $id; function __construct($id) { $this->id = $id; } static function get_current() { return self::$cur; } function id() { return $this->id; } function get_schema() { return new Sabona_Schema($this->id); } }
function wpcf7_contact_form($id) { return new WPCF7_ContactForm($id); }
require $argv[1];
foreach ($GLOBALS['hooks']['wpcf7_enqueue_scripts'] as $cb) { $cb(); }
foreach ($GLOBALS['hooks']['wp_enqueue_scripts'] as $cb) { $cb(); }
foreach (array_filter(explode(',', $argv[2])) as $id) {
    WPCF7_ContactForm::$cur = new WPCF7_ContactForm((int) $id);
    foreach ($GLOBALS['hooks']['wpcf7_form_hidden_fields'] as $cb) { $cb([]); }
}
ob_start();
foreach ($GLOBALS['hooks']['wp_footer'] as $cb) { $cb(); }
echo json_encode(['inline' => $GLOBALS['inline'], 'footer' => ob_get_clean()], JSON_UNESCAPED_UNICODE);
