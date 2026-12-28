# Адрес боя → адрес теста (guid не трогаем), сброс CSS Elementor, проверка. Запускать на тесте в корне сайта.
set -e
WP(){ php8.2 -d memory_limit=512M /usr/local/bin/wp-cli.phar "$@" --skip-plugins --skip-themes --exec='define("DISABLE_WP_CRON", true);'; }
[ -f /usr/local/bin/wp-cli.phar ] || { echo "нет wp-cli.phar"; exit 1; }
WP core version
O=rover-stone.ru; N=rover-stone.sheer82.ru
for s in https http; do
  WP search-replace "$s://$O" "https://$N" --all-tables-with-prefix --skip-columns=guid --precise --report-changed-only
  WP search-replace "$s:\\/\\/$O" "https:\\/\\/$N" --all-tables-with-prefix --skip-columns=guid --precise --report-changed-only
done
WP option get home; WP option get siteurl
