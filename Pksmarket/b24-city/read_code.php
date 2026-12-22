<?php
// Только чтение: код города в цепочке заявка → Б24
$r = $_SERVER['DOCUMENT_ROOT'];
foreach (['/local/templates/pks/pks-b24.php', '/local/templates/pks/pks-telegram.php'] as $f) {
    echo "===== $f (" . @filesize($r.$f) . " b, " . date('Y-m-d H:i', @filemtime($r.$f)) . ")\n";
    echo @file_get_contents($r.$f), "\n";
}
$a = @file_get_contents($r.'/local/tools/ajax.php');
echo "===== /local/tools/ajax.php (" . strlen($a) . " b, " . date('Y-m-d H:i', @filemtime($r.'/local/tools/ajax.php')) . ")\n";
echo $a, "\n";
