# Выполняется на хостинге через `ssh … bash -s`. Перед текстом приходят MODE (db|files), ROOT, CMS.
# Код 5 не использовать: так sshpass сообщает о неверном пароле.
# Пишет в stdout gzip-поток: дамп БД или архив файлов сайта. PHP-часть совместима со старым CLI (5.4+).
set -o pipefail
cd "$ROOT" || {
  echo "нет папки $ROOT" >&2; exit 3
}

if [ "$MODE" = files ]; then
  # Кеши и чужие бэкапы не нужны при восстановлении. tar: код 1 = файл менялся во время чтения, не ошибка.
  {
    nice -n 19 tar -cf - --warning=no-file-changed --warning=no-file-removed --ignore-failed-read \
      --exclude=./bitrix/cache --exclude=./bitrix/managed_cache --exclude=./bitrix/stack_cache \
      --exclude=./bitrix/html_pages --exclude=./bitrix/backup --exclude=./upload/resize_cache \
      --exclude=./upload/tmp --exclude=./wp-content/cache --exclude=./wp-content/ai1wm-backups \
      --exclude=./wp-content/updraft --exclude=./wp-content/duplicator-backups --exclude=./assets/cache . </dev/null
    rc=$?
    [ "$rc" -le 1 ] || exit "$rc"
  } | nice -n 19 gzip -1
  exit
fi

# CMS=sqlite:<путь от ROOT> — SQLite без PHP (zavod-doorhan.ru). .dump читает в одной транзакции:
# согласованный снимок, а живой файл с WAL в tar может попасть посреди записи.
if [ "${CMS#sqlite:}" != "$CMS" ]; then
  f=${CMS#sqlite:}
  # Без проверки sqlite3 молча создаст пустую базу и «успешно» её выгрузит.
  [ -f "$f" ] || {
    echo "нет файла SQLite $ROOT/$f" >&2; exit 7
  }
  nice -n 19 sqlite3 -bail -readonly "$f" .dump | nice -n 19 gzip -1
  exit
fi

umask 077
CNF=$(mktemp) || exit 4
trap 'rm -f "$CNF"' EXIT

DB=$(CMS="$CMS" CNF="$CNF" php <<'PHP'
<?php
$cms = getenv('CMS');
$h = $u = $p = $d = '';
// Значение строкового литерала PHP: '…' или "…", внутри возможны экранированные кавычки.
$val = '([\'"])((?:\\\\.|(?!\1).)*)\1';
function rx($file, $re) {
    $t = @file_get_contents($file);
    return ($t !== false && preg_match($re, $t, $m)) ? unq($m[1], $m[2]) : '';
}
// Раскрыть экранирование как PHP: в "…" \$ → $, \\ → \ и т. п.
// shortcut: переменные $x / {$x} внутри "…" не подставляем — в паролях $ экранируют, иначе PHP сам бы их сломал.
function unq($q, $s) {
    if ($q === "'") {
        return strtr($s, array('\\\\' => '\\', "\\'" => "'"));
    }
    return preg_replace_callback('/\\\\(?:([\\\\"$nrtvef])|([0-7]{1,3})|x([0-9A-Fa-f]{1,2}))/', function ($m) {
        if (isset($m[3]) && $m[3] !== '') {
            return chr(hexdec($m[3]));
        }
        if (isset($m[2]) && $m[2] !== '') {
            return chr(octdec($m[2]) & 255);
        }
        $map = array('n' => "\n", 't' => "\t", 'r' => "\r", 'v' => "\v", 'e' => "\x1b", 'f' => "\f");
        return isset($map[$m[1]]) ? $map[$m[1]] : $m[1];
    }, $s);
}
if ($cms === 'wp') {
    foreach (array('h' => 'DB_HOST', 'u' => 'DB_USER', 'p' => 'DB_PASSWORD', 'd' => 'DB_NAME') as $v => $k) {
        $$v = rx('wp-config.php', '/define\(\s*[\'"]' . $k . '[\'"]\s*,\s*' . $val . '\s*\)/s');
    }
} elseif ($cms === 'modx') {
    foreach (array('h' => 'database_server', 'u' => 'database_user', 'p' => 'database_password', 'd' => 'dbase') as $v => $k) {
        $$v = rx('manager/includes/config.inc.php', '/\$' . $k . '\s*=\s*' . $val . '\s*;/s');
    }
    $d = trim($d, '`');
} elseif ($cms === 'bitrix') {
    $s = @include 'bitrix/.settings.php';
    $c = (is_array($s) && isset($s['connections']['value']['default'])) ? $s['connections']['value']['default'] : null;
    if ($c) {
        $h = $c['host']; $u = $c['login']; $p = $c['password']; $d = $c['database'];
    } else {
        foreach (array('h' => 'DBHost', 'u' => 'DBLogin', 'p' => 'DBPassword', 'd' => 'DBName') as $v => $k) {
            $$v = rx('bitrix/php_interface/dbconn.php', '/\$' . $k . '\s*=\s*' . $val . '\s*;/s');
        }
    }
}
if ($d === '') {
    exit(1); // текст ошибки пишет bash: STDERR есть не во всех PHP на хостингах
}
$cnf = "[client]\nuser=\"" . addcslashes($u, "\\\"") . "\"\npassword=\"" . addcslashes($p, "\\\"") . "\"\n";
// host бывает «host:порт» или «host:/путь/к/сокету»
if (preg_match('~^(.*?):(\d+)$~', $h, $m)) {
    $cnf .= "host={$m[1]}\nport={$m[2]}\n";
} elseif (preg_match('~^(.*?):(/.+)$~', $h, $m)) {
    $cnf .= "host={$m[1]}\nsocket={$m[2]}\n";
} elseif ($h !== '') {
    $cnf .= "host=$h\n";
}
file_put_contents(getenv('CNF'), $cnf);
echo $d;
PHP
) || DB=
[ -n "$DB" ] || {
  echo "не нашёл настройки БД ($CMS) в $ROOT" >&2; exit 7
}

EXTRA=
# Без конвейера: при pipefail grep -q обрывает --help (SIGPIPE, код 141), и флаг терялся (u-seal.ru: клиент 8.0, сервер 5.7).
case "$(mysqldump --help 2>/dev/null)" in *column-statistics*) EXTRA=--column-statistics=0 ;; esac
nice -n 19 mysqldump --defaults-extra-file="$CNF" --single-transaction --quick --no-tablespaces \
  --default-character-set=utf8mb4 $EXTRA "$DB" </dev/null | gzip -6
