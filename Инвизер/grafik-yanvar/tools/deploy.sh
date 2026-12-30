#!/bin/bash
# deploy.sh dst|src [files|all] — dst = тест, src = бой (только по команде пользователя).
# Файл на сервере должен совпадать с before/ или theme/, иначе стоп: его правили без нас.
set -euo pipefail
cd "$(dirname "$0")/.."
side=$1; what=${2:-all}
case $side in dst) dir=. ;; src) dir=invizer.ru/public_html ;; *) echo "dst или src"; exit 1 ;; esac
rs() { uv run --no-project --with paramiko python ../copy/rs.py "$side" "$@"; }
T=wp-content/themes/maintheme
WP="cd ~/$dir && php8.3 /usr/local/bin/wp-cli.phar"
for f in front-page.php css/main.css; do
  now=$(rs run "md5sum < ~/$dir/$T/$f" </dev/null | cut -d' ' -f1)
  old=$(md5 -q "before/$(basename $f)"); new=$(md5 -q "theme/$f"); last=$(cat "tools/.last-$side-$(basename $f)" 2>/dev/null || true)
  if [ "$now" != "$old" ] && [ "$now" != "$new" ] && [ "$now" != "$last" ]; then echo "СТОП: $f на сервере другой ($now)"; exit 1; fi
done
if [ "$what" = all ]; then
  rs run "cat > ~/.inv-install.php" < tools/install.php
  rs run "$WP eval-file ~/.inv-install.php backup" </dev/null > "before/slides-$side-$(date +%Y%m%d-%H%M%S).json"
fi
for f in css/main.css front-page.php; do
  rs run "cat > ~/$dir/$T/$f.new && chmod --reference=\$HOME/$dir/$T/$f ~/$dir/$T/$f.new; mv ~/$dir/$T/$f.new ~/$dir/$T/$f" < "theme/$f"
  md5 -q "theme/$f" > "tools/.last-$side-$(basename $f)"
done
rs run "php8.3 -l ~/$dir/$T/front-page.php; cd ~/$dir/$T && md5sum front-page.php css/main.css" </dev/null
md5 -r theme/front-page.php theme/css/main.css
if [ "$what" = all ]; then
  rs run "cat > ~/.inv-slide.jpg" < grafik-yanvar-2027.jpg
  rs run "$WP eval-file ~/.inv-install.php add ~/.inv-slide.jpg; rm -f ~/.inv-install.php ~/.inv-slide.jpg" </dev/null
fi
