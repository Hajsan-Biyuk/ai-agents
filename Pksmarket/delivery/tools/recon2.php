<?php
// Разведка: формы-образцы и как TG/Б24 берут поля (только чтение)
$d = $_SERVER['DOCUMENT_ROOT'];
foreach (glob($d . '/include/forms/*.php') as $f) echo 'forms: ', basename($f), ' ', filesize($f), "\n";
foreach (['/include/forms/calculator-delivery.php', '/include/forms/call-b2b.php', '/include/forms/consultation-delivery.php'] as $rel) {
    $p = $d . $rel;
    echo "=== $rel\n", is_file($p) ? file_get_contents($p) : 'НЕТ', "\n";
}
foreach (['/local/templates/pks/pks-telegram.php', '/local/templates/pks/pks-b24.php'] as $rel) {
    $c = file_get_contents($d . $rel);
    echo "=== $rel grep\n";
    foreach (explode("\n", $c) as $i => $l) if (preg_match('/usr-|form-title|label|function /', $l)) echo $i + 1, ': ', rtrim($l), "\n";
}
$c = file_get_contents($d . '/local/templates/pks/footer.php');
echo "=== footer.php 100-150\n", implode("\n", array_slice(explode("\n", $c), 99, 50)), "\n";
echo 'footer md5 ', md5($c), "\n";
