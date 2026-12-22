<?php
// Самопроверка pks_b24_city_from_phone и выбора города в pks_b24_send_lead (без сети)
define('B_PROLOG_INCLUDED', true);
require __DIR__ . '/pks-b24.php';
$cases = array(
    '+7 (978) 343-59-46' => 'Симферополь', '89785520494' => 'Симферополь', '9781234567' => 'Симферополь',
    '+7 (949) 728-81-63' => 'Мариуполь', '+7 (918) 187-45-04' => '', '+7 (891) 111-11-11' => '', '' => '', '978' => '',
);
foreach ($cases as $in => $want) {
    $got = pks_b24_city_from_phone($in);
    if ($got !== $want) { echo "FAIL $in: '$got' != '$want'\n"; exit(1); }
}
echo "OK phone\n";
