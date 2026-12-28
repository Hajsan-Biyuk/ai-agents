g(){ php8.4 -r '$c=file_get_contents("wp-config.php");preg_match("/define\(\s*[\x27\"]".$argv[1]."[\x27\"]\s*,\s*([\x27\"])((?:\\\\.|(?!\\1).)*)\\1/s",$c,$m);echo stripslashes($m[2]);' "$1"; }
export MYSQL_PWD="$(g DB_PASSWORD)"; M="mysql -h localhost -u$(g DB_USER) $(g DB_NAME)"
$M -N -e "show tables" | while read -r t; do echo "$t $($M -N -e "select count(*) from \`$t\`" </dev/null)"; done
