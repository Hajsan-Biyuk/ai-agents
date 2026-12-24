<?php
// Самопроверка pks_b24_form_city: только функции, без вызова Б24. php tools/test_city.php
define('B_PROLOG_INCLUDED', true);
require __DIR__ . '/../site/local/templates/pks/pks-b24.php';
$cases = array(
    array(array('usr-city' => 'Краснодар'), 'Краснодар'),
    array(array('usr-city' => ' Симферополь '), 'Симферополь'),
    array(array('usr-city' => 'Мариуполь'), 'Мариуполь'),
    array(array('usr-city' => ''), ''),
    array(array(), ''),
    array(array('usr-city' => 'Москва'), ''),
    array(array('usr-city' => '<b>Краснодар</b>'), ''),
    array(array('usr-city' => 'краснодар'), ''),
);
$fail = 0;
foreach ($cases as $c) {
    $got = pks_b24_form_city($c[0]);
    if ($got !== $c[1]) { $fail++; echo 'FAIL ', json_encode($c[0], JSON_UNESCAPED_UNICODE), ' => ', $got, "\n"; }
}
echo $fail ? "FAILED $fail\n" : 'OK ' . count($cases) . "\n";
exit($fail ? 1 : 0);
