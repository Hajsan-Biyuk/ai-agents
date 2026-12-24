<?php
// Только чтение: новый pks-b24.php подключается и разбирает город
require_once $_SERVER['DOCUMENT_ROOT'] . '/local/templates/pks/pks-b24.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/local/templates/pks/pks-telegram.php';
echo 'php ', PHP_VERSION, "\n";
foreach (array('Мариуполь', 'Москва', '') as $c) echo json_encode($c, JSON_UNESCAPED_UNICODE), ' => ', json_encode(pks_b24_form_city(array('usr-city' => $c)), JSON_UNESCAPED_UNICODE), "\n";
echo 'tg ', function_exists('pks_telegram_send_lead') ? 'ok' : 'NO', "\n";
