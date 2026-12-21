<?php
// Разведка кнопки «Узнать стоимость доставки» на /delivery/ (только чтение)
$d = $_SERVER['DOCUMENT_ROOT'];
$show = function ($rel) use ($d) {
    $p = $d . $rel;
    if (!is_file($p)) { echo "=== $rel: НЕТ\n"; return; }
    $c = file_get_contents($p);
    echo "=== $rel (", strlen($c), " bytes, md5 ", md5($c), ")\n", $c, "\n";
};
$show('/delivery/index.php');
// где кнопка
$hits = [];
foreach (array_merge(glob($d . '/include/*.php'), glob($d . '/include/*/*.php'), glob($d . '/delivery/*.php')) as $f) {
    if (strpos(file_get_contents($f), 'Узнать стоимость доставки') !== false) $hits[] = substr($f, strlen($d));
}
echo 'button in: ', implode(', ', $hits), "\n";
foreach ($hits as $h) $show($h);
// где модалки
$t = $d . '/local/templates/pks';
foreach (['/footer.php'] as $f) {
    $c = file_get_contents($t . $f);
    foreach (explode("\n", $c) as $i => $l) if (preg_match('/modal|IncludeFile|include/i', $l)) echo "footer.php:", $i + 1, ": ", trim($l), "\n";
}
$show('/local/tools/ajax.php');
