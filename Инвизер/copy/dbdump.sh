# Дамп базы боя в stdout (gzip). Запускать на бою в корне сайта; пароль берём из wp-config, на диск ничего не пишем.
set -o pipefail
g(){ php8.4 -r '$c=file_get_contents("wp-config.php");preg_match("/define\(\s*[\x27\"]".$argv[1]."[\x27\"]\s*,\s*([\x27\"])((?:\\\\.|(?!\\1).)*)\\1/s",$c,$m);echo stripslashes($m[2]);' "$1"; }
export MYSQL_PWD="$(g DB_PASSWORD)"
nice -n 19 mysqldump -h localhost -u"$(g DB_USER)" --single-transaction --quick --no-tablespaces --set-gtid-purged=OFF --column-statistics=0 --default-character-set=utf8mb4 "$(g DB_NAME)" | gzip -6
