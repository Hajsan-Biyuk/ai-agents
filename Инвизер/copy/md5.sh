# Сверка файлов боя и теста по md5: md5.sh → stage/src.md5, stage/dst.md5, stage/need.list (чего не хватает на тесте).
cd "$(dirname "$0")" || exit 1
umask 077
R="uv run -q --no-project --with paramiko python rs.py"
C='find . -path ./wp-content/cache -prune -o -type f -print0 | nice -n 19 xargs -0 md5sum'
$R src run "cd invizer.ru/public_html && $C" </dev/null >stage/src.md5 &
$R dst run "$C" </dev/null >stage/dst.md5 &
wait
python3 -I md5cmp.py stage
