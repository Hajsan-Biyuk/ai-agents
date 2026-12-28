# Старые wp_* теста → old_wp_*, затем импорт дампа боя из stdin (gzip). Перед текстом скрипта — dstdb.sh; скрипт передаётся в команде (base64), stdin занят дампом.
set -o pipefail
n=$($M -N -e "select count(*) from information_schema.tables where table_schema=database() and table_name like 'old\_%'")
if [ "$n" = 0 ]; then
  for t in $($M -N -e "show tables like 'wp\_%'"); do $M -e "rename table \`$t\` to \`old_$t\`" || exit 1; done
fi
[ "$($M -N -e "show tables like 'wp\_%'" | wc -l)" = 0 ] || { echo "остались таблицы wp_ — стоп"; exit 1; }
gunzip | $M
echo "импорт: код $?"
$M -N -e "select table_name from information_schema.tables where table_schema=database()" | while read -r t; do echo "$t $($M -N -e "select count(*) from \`$t\`" </dev/null)"; done
