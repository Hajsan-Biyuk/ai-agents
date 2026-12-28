#!/bin/sh
# Заливка раздела на тест (dst = invizer.sheer82.ru). Доступы — ../../.env, канал — ../../copy/rs.py.
# deploy.sh        — новые файлы темы
# deploy.sh patch  — ещё и правки существующих файлов темы (один раз; повторно patch откажется)
set -e
cd "$(dirname "$0")/.."
run() { uv run -q --no-project --with paramiko python ../copy/rs.py dst run "$1"; }
find theme -name '*.php' -print | while read -r f; do php -l "$f" >/dev/null; done
COPYFILE_DISABLE=1 tar -C theme -cf - . | run 'tar -xf - -C wp-content/themes/maintheme && echo залито'
if [ "$1" = patch ]; then
	run 'cd wp-content/themes/maintheme && patch -p1 --dry-run >/dev/null && echo можно' < theme-existing.patch
	run 'cd wp-content/themes/maintheme && patch -p1 -b -z .before-optika && for f in functions.php footer.php category.php single-service.php; do php8.4 -l $f; done' < theme-existing.patch
fi
