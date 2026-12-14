#!/bin/bash
# Проверка разбора настроек БД в remote.sh: пароль из my.cnf должен совпасть с тем, что видит сам PHP.
# Запуск локально (нужен php): bash BackupsAutoSites/test-parse.sh
# shellcheck disable=SC2016  # в одинарных кавычках PHP-код, а не переменные bash
set -u
cd "$(dirname "$0")" || exit 1
PHPCODE=$(sed -n '/^<?php$/,/^PHP$/p' remote.sh | sed '$d')
fail=0

check() { # cms файл_конфига php-выражение_эталона
  local cms=$1 file=$2 expr=$3 dir got want
  dir=$(mktemp -d)
  mkdir -p "$dir/$(dirname "$file")"
  cat >"$dir/$file"
  (cd "$dir" && CMS=$cms CNF="$dir/cnf" php <<<"$PHPCODE" >/dev/null)
  got=$(php -r '$c = file_get_contents($argv[1]); preg_match("/^password=\"(.*)\"$/m", $c, $m); echo bin2hex(stripcslashes($m[1]));' "$dir/cnf")
  want=$(cd "$dir" && php -r "error_reporting(0); include '$file'; echo bin2hex($expr);")
  if [ "$got" = "$want" ] && [ -n "$want" ]; then echo "ok   $cms $file"; else
    echo "FAIL $cms $file: $got != $want"
    fail=1
  fi
  rm -rf "$dir"
}

check wp wp-config.php DB_PASSWORD <<'EOF'
<?php
define( 'DB_NAME', "db" );
define( 'DB_USER', "u" );
define( 'DB_PASSWORD', "a\$b{c}\\d\"e#f" );
define( 'DB_HOST', "localhost" );
EOF

check wp wp-config.php DB_PASSWORD <<'EOF'
<?php
define('DB_NAME', 'db');
define('DB_USER', 'u');
define('DB_PASSWORD', 'x\'y\\z$w"q');
define('DB_HOST', 'localhost:3306');
EOF

check modx manager/includes/config.inc.php '$database_password' <<'EOF'
<?php
$database_server = 'localhost';
$database_user = 'u';
$database_password = "p\$1\\2";
$dbase = '`db`';
EOF

check bitrix bitrix/php_interface/dbconn.php '$DBPassword' <<'EOF'
<?php
$DBHost = "localhost";
$DBLogin = "u";
$DBPassword = 'p\'1';
$DBName = "db";
EOF

exit "$fail"
