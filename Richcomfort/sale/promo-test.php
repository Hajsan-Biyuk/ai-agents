<?php
// php Richcomfort/sale/promo-test.php — новая цена = цена − 11% от цены фабрики, процент ровно на 11 пунктов выше.
define("B_PROLOG_INCLUDED", true);
require __DIR__ . "/../redesign/site/local/templates/.default/rc/promo.php";
$before = [];
foreach (json_decode(file_get_contents(__DIR__ . "/../backup/2026-12-29-promo11/elements-before.json"), true) as $e) {
    $before[$e["ID"]] = $e;
}
$num = fn($s) => (int) preg_replace("/\D/", "", explode("#", (string) $s)[0]);
$ok = fn($c, $m) => $c ?: exit("FAIL {$m}\n");
foreach (rc_promo_pairs() as [$ib, $id, $code, $was, $now]) {
    $e = $before[$id];
    $cur = $e["P"][$code] ?? $e[$code];
    $hits = substr_count(implode("\n", (array) $cur), $was);
    $ok($hits === 1, "{$id} {$code}: «{$was}» встречается {$hits} раз");
    $ok(!str_contains(implode("\n", (array) $cur), $now), "{$id} {$code}: «{$now}» уже есть — возврат испортит текст");
    $old = $num($e["P"]["PRICEOLD"] ?? "") ?: ($id === 19208 ? 1561980 : 0);
    if ($code === "PRICE") {
        $ok($num($now) === (int) round($num($was) - $old * 0.11), "{$id}: цена");
        $a = round((1 - $num($was) / $old) * 100);
        $b = round((1 - $num($now) / $old) * 100);
        $ok($b - $a == 11, "{$id}: {$a}% → {$b}%");
        $pct[$id] = $b;
    }
    if ($code === "SALE_TEXT") {
        $ok($now === "-" . $pct[$id] . "%", "{$id}: плашка {$now}, по ценам {$pct[$id]}%");
    }
}
echo "OK\n";
