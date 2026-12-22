<?php
$r = $_SERVER['DOCUMENT_ROOT'];
$js = explode("\n", @file_get_contents($r.'/local/templates/pks/js/app.js'));
echo "===== app.js 80-175\n";
for ($i = 79; $i < 175 && $i < count($js); $i++) echo ($i+1).': '.rtrim($js[$i])."\n";
echo "===== getCurrentCity( / set-geolocation callers\n";
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($r.'/local', FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    if (!preg_match('/\.(php|js)$/', $f) || strpos($f, '.min.') !== false) continue;
    foreach (explode("\n", file_get_contents($f)) as $n => $l)
        if (preg_match('/getCurrentCity\s*\(|FIRST_CITIES_SET|ymaps\.geolocation/', $l)) echo substr($f, strlen($r)).':'.($n+1).': '.trim(substr($l, 0, 200))."\n";
}
