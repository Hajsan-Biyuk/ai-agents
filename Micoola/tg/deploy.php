<?php
// Разовый установщик Telegram-заявок, запускает deploy.py. __DATA__ — base64 JSON.
$d = json_decode(base64_decode('__DATA__'), true);
$root = $_SERVER['DOCUMENT_ROOT'];
$fail = function ($m) {
    echo "STOP: $m\n";
    exit();
};

$saved = [];
foreach ($d['files'] as $f) {
    $abs = $root . $f['path'];
    $data = base64_decode($f['b64']);
    if (md5($data) !== $f['md5']) $fail("битый файл {$f['path']}");
    if ($f['orig'] === null) {
        if (file_exists($abs) && md5_file($abs) !== $f['md5']) $fail("{$f['path']} уже есть и отличается");
    } else {
        $cur = md5_file($abs);
        if ($cur === $f['md5']) { echo "уже залит {$f['path']}\n"; continue; }
        if ($cur !== $f['orig']) $fail("{$f['path']} на сайте изменился (md5 $cur), сверить с бэкапом");
        $saved[$abs] = file_get_contents($abs);
    }
    if (substr($f['path'], -4) === '.php') {
        try { token_get_all($data, TOKEN_PARSE); } catch (\ParseError $e) { $fail("синтаксис {$f['path']}: " . $e->getMessage()); }
    }
    echo "ok {$f['path']}\n";
}
if ($d['dry']) $fail('dry-run, ничего не записано');

$created = [];
foreach ($d['files'] as $f) {
    $abs = $root . $f['path'];
    if ($f['orig'] === null && !file_exists($abs)) $created[] = $abs;
    if ($f['orig'] !== null && !isset($saved[$abs])) continue;
    if (file_put_contents($abs, base64_decode($f['b64'])) === false || md5_file($abs) !== $f['md5']) {
        foreach ($saved as $p => $s) file_put_contents($p, $s);
        foreach ($created as $p) @unlink($p);
        $fail("не записан {$f['path']}, откат");
    }
}
\Bitrix\Main\Config\Option::set('micoola.tg', 'tg_token', $d['token']);
\Bitrix\Main\Config\Option::set('micoola.tg', 'tg_chat', $d['chat']);
if (function_exists('opcache_reset')) opcache_reset();

$http = new \Bitrix\Main\Web\HttpClient(['socketTimeout' => 30, 'streamTimeout' => 30]);
$html = (string) $http->get('https://www.micoola.ru/?tgcheck=' . time());
$ok = $http->getStatus() == 200 && strpos($html, '/js/source.js') !== false && !preg_match('~Fatal error|Parse error|<b>Warning</b>~', $html);
echo 'check / → ', $http->getStatus(), ' ', strlen($html), " байт, source.js: ", strpos($html, '/js/source.js') !== false ? 'да' : 'нет', "\n";
if (!$ok) {
    foreach ($saved as $p => $s) file_put_contents($p, $s);
    foreach ($created as $p) @unlink($p);
    if (function_exists('opcache_reset')) opcache_reset();
    $fail('главная не прошла проверку — ВСЁ ОТКАЧЕНО');
}
echo "DONE\n";
