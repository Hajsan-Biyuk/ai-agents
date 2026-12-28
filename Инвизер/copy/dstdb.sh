# Доступ к базе теста из его wp-config: подключать перед командами (пароль — только в окружении).
g(){ php8.4 -r 'define("ABSPATH","/x/");$c=file_get_contents("wp-config.php");preg_match("/define\(\s*\x27".$argv[1]."\x27\s*,\s*\x27((?:\\\\.|[^\x27\\\\])*)\x27/s",$c,$m);echo strtr($m[1],["\\\\\\\\"=>"\\\\","\\\\\x27"=>"\x27"]);' "$1"; }
export MYSQL_PWD="$(g DB_PASSWORD)"; U="$(g DB_USER)"; D="$(g DB_NAME)"; M="mysql -h localhost -u$U $D --default-character-set=utf8mb4"
