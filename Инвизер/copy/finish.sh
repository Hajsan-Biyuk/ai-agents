# На тесте в корне сайта: чистка кеша страниц боя, адрес боя → адрес теста (guid не трогаем), свой ключ бриджа.
set -e
WP(){ php8.4 -d memory_limit=512M -d display_errors=0 /usr/local/bin/wp-cli.phar "$@" --skip-plugins --skip-themes --exec='define("DISABLE_WP_CRON", true);'; }
WP core version
WP db query "delete from wp_options where option_name like '\_transient\_cx\_page\_cache\_%' or option_name like '\_transient\_timeout\_cx\_page\_cache\_%'; optimize table wp_options" >/dev/null 2>&1 || {
  WP eval 'global $wpdb; echo "кеш страниц удалён: ", $wpdb->query("DELETE FROM $wpdb->options WHERE option_name LIKE \"%transient%cx_page_cache_%\""), PHP_EOL;'; }
O=invizer.ru; N=invizer.sheer82.ru
for s in https http; do
  WP search-replace "$s://$O" "https://$N" --all-tables-with-prefix --skip-columns=guid --precise --report-changed-only
  WP search-replace "$s:\\/\\/$O" "https:\\/\\/$N" --all-tables-with-prefix --skip-columns=guid --precise --report-changed-only
done
WP option get home; WP option get siteurl
