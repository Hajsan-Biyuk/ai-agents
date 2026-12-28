# stdin: этот скрипт до строки __DUMP__, дальше — дамп .sql.gz. Пароль берём из wp-config теста.
set -o pipefail
g(){ php8.2 -r '$c=file_get_contents("wp-config.php");preg_match("/define\(\s*\x27".$argv[1]."\x27\s*,\s*\x27((?:\\\\.|[^\x27\\\\])*)\x27/s",$c,$m);echo stripslashes($m[1]);' "$1"; }
export MYSQL_PWD="$(g DB_PASSWORD)"; M="mysql -h localhost -u$(g DB_USER) $(g DB_NAME) --default-character-set=utf8mb4"
n=$($M -N -e 'show tables' | wc -l); [ "$n" = 0 ] || { echo "в базе уже $n таблиц — стоп"; exit 1; }
gunzip | $M; echo "импорт $?"
for t in $($M -N -e 'show tables'); do echo "$t $($M -N -e "select count(*) from \`$t\`")"; done
