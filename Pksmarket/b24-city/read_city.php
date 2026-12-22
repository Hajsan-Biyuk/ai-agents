<?php
// Только чтение: как сайт определяет город (init.php, app.js)
$r = $_SERVER['DOCUMENT_ROOT'];
$files = ['/local/php_interface/init.php'];
foreach (glob($r.'/local/php_interface/include/*.php') ?: [] as $f) $files[] = substr($f, strlen($r));
foreach ($files as $f) {
    $s = @file_get_contents($r.$f);
    if ($s === false) continue;
    echo "===== $f (".strlen($s)." b)\n";
    // функции про город — целиком
    if (preg_match_all('/function\s+(getCurrentCityInfo|GetNearCity|setCurrentCityFV|setCurrentCityByName|getCurrentCity\w*|\w*[Cc]ity\w*)\s*\(/', $s, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as $i => $hit) {
            $start = $hit[1];
            $depth = 0; $j = strpos($s, '{', $start); $k = $j;
            for (; $k < strlen($s); $k++) { if ($s[$k] === '{') $depth++; elseif ($s[$k] === '}' && --$depth === 0) break; }
            echo "--- ".$m[1][$i][0]."\n".substr($s, $start, $k - $start + 1)."\n";
        }
    }
    foreach (explode("\n", $s) as $n => $l) if (preg_match('/CITIES_SLUG|HTTP_HOST|SERVER_NAME/', $l)) echo ($n+1).': '.trim($l)."\n";
}
$js = @file_get_contents($r.'/local/templates/pks/js/app.js');
echo "===== app.js geolocation\n";
foreach (explode("\n", $js) as $n => $l) if (preg_match('/geolocation|FIRST_CITIES_SET|LINK|set-city|set-search-city/i', $l)) echo ($n+1).': '.trim($l)."\n";
