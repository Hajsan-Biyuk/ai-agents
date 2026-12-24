<?php
// Самопроверка include без Битрикса: с плитками — заголовок без «смотреть все», без плиток — пусто.
define('CATALOG', 2); define('TMPL_URL', '/local/templates/pks');
class FakeApp { public $out = ''; function IncludeComponent() { echo $this->out; } }
function getCurrentCity() { return 'simferopol'; }
function render($out) { global $APPLICATION; $APPLICATION = new FakeApp; $APPLICATION->out = $out; ob_start(); include __DIR__ . '/../site/main-section-categories.php'; return ob_get_clean(); }
$with = render('<div class="slider-categories"><div><a class="item-subcategory">x</a></div></div>');
assert(strpos($with, 'Каталог стройматериалов в Симферополе') !== false && strpos($with, 'смотреть все') === false && strpos($with, 'item-subcategory') !== false);
$without = render("<div class=\"slider-categories\">\n</div>");
assert(trim($without) === '', 'пустой каталог должен давать пустой вывод: ' . $without);
echo "ok\n";
