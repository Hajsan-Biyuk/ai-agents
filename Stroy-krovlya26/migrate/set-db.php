<?php
// Новая БД в bitrix/.settings.php и dbconn.php. Данные — из окружения SK5_DB_*. PHP 5.6 (CLI на Beget).
// Меняет только host/database/login/password подключения default, остальное сверяет до/после.
$root = "/home/s/stroyk5a/stroy-krovlya26.ru/public_html";
$new = [
    "host" => "localhost",
    "database" => getenv("SK5_DB_NAME"),
    "login" => getenv("SK5_DB_USER"),
    "password" => getenv("SK5_DB_PASS"),
];
foreach ($new as $k => $v) {
    if ($v === false || $v === "") {
        fwrite(STDERR, "нет $k\n");
        exit(1);
    }
}
$dry = in_array("--dry", $argv, true);

// .settings.php
$f = "$root/bitrix/.settings.php";
$src = file_get_contents($f);
$before = include $f;
$p = strpos($src, "'connections'");
if ($p === false) {
    fwrite(STDERR, "нет connections\n");
    exit(1);
}
$head = substr($src, 0, $p);
$tail = substr($src, $p);
foreach ($new as $k => $v) {
    $cnt = 0;
    $tail = preg_replace_callback(
        "/('$k'\\s*=>\\s*)('(?:[^'\\\\]|\\\\.)*'|\"(?:[^\"\\\\]|\\\\.)*\")/",
        function ($m) use ($v) {
            return $m[1] . var_export($v, true);
        },
        $tail,
        1,
        $cnt
    );
    if ($cnt !== 1) {
        fwrite(STDERR, ".settings.php: ключ $k не найден\n");
        exit(1);
    }
}
$out = $head . $tail;
$tmp = "$root/bitrix/.settings.sk5tmp.php";
file_put_contents($tmp, $out);
$after = include $tmp;
unlink($tmp);
$c = $after["connections"]["value"]["default"];
foreach ($new as $k => $v) {
    if ($c[$k] !== $v) {
        fwrite(STDERR, "проверка: $k не совпал\n");
        exit(1);
    }
}
// всё, кроме четырёх ключей, должно совпасть
$b2 = $before;
$a2 = $after;
foreach ($new as $k => $v) {
    unset(
        $b2["connections"]["value"]["default"][$k],
        $a2["connections"]["value"]["default"][$k]
    );
}
if ($b2 !== $a2) {
    fwrite(STDERR, "проверка: изменилось что-то кроме доступов\n");
    exit(1);
}
echo ".settings.php: ok (className=" . $c["className"] . ")\n";

// dbconn.php — в новых версиях доступов к БД там нет
$f2 = "$root/bitrix/php_interface/dbconn.php";
$src2 = file_get_contents($f2);
$map = [
    "DBHost" => "host",
    "DBName" => "database",
    "DBLogin" => "login",
    "DBPassword" => "password",
];
$n2 = 0;
foreach ($map as $var => $k) {
    $v = $new[$k];
    $src2 = preg_replace_callback(
        "/(\\\$$var\\s*=\\s*)('(?:[^'\\\\]|\\\\.)*'|\"(?:[^\"\\\\]|\\\\.)*\")/",
        function ($m) use ($v) {
            return $m[1] . var_export($v, true);
        },
        $src2,
        1,
        $cnt
    );
    $n2 += $cnt;
}
echo "dbconn.php: найдено переменных БД $n2\n";

// подключение
$m = @new mysqli($c["host"], $c["login"], $c["password"], $c["database"]);
if ($m->connect_errno) {
    fwrite(STDERR, "БД не подключилась: " . $m->connect_error . "\n");
    exit(1);
}
echo "БД: ok, b_option=" .
    $m->query("select count(*) from b_option")->fetch_row()[0] .
    "\n";

if ($dry) {
    echo "dry-run, файлы не записаны\n";
    exit(0);
}
file_put_contents($f, $out);
if ($n2) {
    file_put_contents($f2, $src2);
}
echo "записано\n";
