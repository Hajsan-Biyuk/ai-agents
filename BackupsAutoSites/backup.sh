#!/bin/bash
# Еженедельный бэкап сайтов на Яндекс.Диск: БД + файлы потоком с хостинга, без копии на VPS.
# Запуск: backup.sh [папка_сайта ...]   без аргументов — все сайты из sites.conf.
# Результат: disk:/AutoBackupsSitesCron/<сайт>/<ГГГГ-ММ-ДД>/{db.sql.gz,files.tar.gz}, хранятся 2 последние версии.
set -uo pipefail

DIR=/opt/sheer-backup
BASE=disk:/AutoBackupsSitesCron
KEEP=2
API=https://cloud-api.yandex.net/v1/disk
DATE=$(TZ=Europe/Moscow date +%F)
LOG_DIR=/var/log/sheer-backup

mkdir -p "$LOG_DIR"
exec 9>"$DIR/.lock"
flock -n 9 || {
  echo "уже идёт другой запуск"; exit 1
}
exec > >(tee -a "$LOG_DIR/$DATE.log") 2>&1
# shellcheck source=/dev/null
. "$DIR/.env.yandex"
AUTH="Authorization: OAuth $YADISK_TOKEN"
TMP=$(mktemp -d)
trap 'rm -rf "$TMP"' EXIT

log() { echo "$(TZ=Europe/Moscow date '+%F %T') $*"; }

# api МЕТОД /путь [параметры curl] — тело ответа в stdout, код возврата ≠ 0 при HTTP ≥ 400.
api() {
  local m=$1 p=$2
  shift 2
  curl -sS --fail-with-body --retry 3 -X "$m" -H "$AUTH" -G "$API$p" "$@"
}

# Удаление и перенос папок на Диске асинхронные: ответ 202 со ссылкой на операцию — ждём её.
wait_op() {
  local href st
  href=$(jq -r '.href // empty' <<<"$1" 2>/dev/null)
  [[ $href == */operations/* ]] || return 0
  for _ in $(seq 360); do
    st=$(curl -sS -H "$AUTH" "$href" | jq -r .status)
    [ "$st" = success ] && return 0
    [ "$st" = failed ] && return 1
    sleep 5
  done
  return 1
}

mkdir_disk() { api PUT /resources --data-urlencode "path=$1" >/dev/null 2>&1 || true; } # 409 = уже есть
remove() {
  local b
  b=$(api DELETE /resources --data-urlencode "path=$1" --data-urlencode permanently=true) || return 1
  wait_op "$b"
}
move() {
  local b
  b=$(api POST /resources/move --data-urlencode "from=$1" --data-urlencode "path=$2" --data-urlencode overwrite=true) || return 1
  wait_op "$b"
}
list_names() { api GET /resources --data-urlencode "path=$1" --data-urlencode limit=1000 | jq -r '._embedded.items[].name'; }

# Значение из .env.backups (формат KEY='value', экранирование как в shell).
env_get() {
  local line
  line=$(grep -m1 "^${1}_${2}=" "$DIR/.env.backups") || return 1
  eval "printf '%s' ${line#*=}"
}

# remote db|files — поток с хостинга. Переменные host/user/pass/root/cms берутся из backup_site.
remote() {
  {
    printf 'MODE=%q ROOT=%q CMS=%q\n' "$1" "$root" "$cms"
    cat "$DIR/remote.sh"
  } |
    SSHPASS=$pass sshpass -e ssh -o StrictHostKeyChecking=accept-new -o UserKnownHostsFile="$DIR/known_hosts" \
      -o PubkeyAuthentication=no -o PreferredAuthentications=password,keyboard-interactive \
      -o LogLevel=ERROR -o ConnectTimeout=30 -o ServerAliveInterval=30 -o ServerAliveCountMax=10 "$user@$host" 'bash -s'
}

# stdin → <путь>.part на Диске. Архивы (.gz) Яндекс через API принимает на ~150 КБ/с, .part — на полной скорости.
stream() {
  local href
  rm -f "$TMP/md5"
  href=$(api GET /resources/upload --data-urlencode "path=$1.part" --data-urlencode overwrite=true | jq -r .href) || return 1
  tee >(md5sum | cut -c1-32 >"$TMP/md5") |
    curl -sS --fail -o /dev/null -T - --speed-limit 10240 --speed-time 600 "$href"
}

# Сверить md5 загруженного .part с потоком, проверить минимальный размер и переименовать в итоговое имя.
finalize() {
  local dst=$1 min=$2 md5 info rmd5='' size
  for _ in $(seq 60); do
    [ -s "$TMP/md5" ] && break
    sleep 1
  done
  md5=$(cat "$TMP/md5" 2>/dev/null)
  rm -f "$TMP/md5"
  for _ in $(seq 120); do
    info=$(api GET /resources --data-urlencode "path=$dst.part" --data-urlencode fields=md5,size 2>/dev/null) &&
      rmd5=$(jq -r '.md5 // empty' <<<"$info") && [ -n "$rmd5" ] && break
    sleep 5
  done
  size=$(jq -r '.size // 0' <<<"${info:-null}")
  [ -n "$md5" ] && [ "$rmd5" = "$md5" ] || {
    log "  md5 не совпал: ${dst##*/}"; return 1
  }
  [ "$size" -ge "$min" ] || {
    log "  слишком маленький файл ${dst##*/}: $size Б"; return 1
  }
  move "$dst.part" "$dst" || return 1
  log "  ${dst##*/}: $((size / 1048576)) МБ, md5 сверен"
}

backup_site() {
  local name=$1 pfx=$2 root=$3 cms=$4 host user pass
  local site="$BASE/$name" part="$BASE/$name/$DATE.part"
  if ! host=$(env_get "$pfx" HOST) || ! user=$(env_get "$pfx" USER) || ! pass=$(env_get "$pfx" PASS); then
    log "  нет доступа $pfx в .env.backups"
    return 1
  fi
  mkdir_disk "$site"
  remove "$part" 2>/dev/null
  mkdir_disk "$part"
  if [ "$cms" != static ]; then
    if ! { remote db | stream "$part/db.sql.gz"; } || ! finalize "$part/db.sql.gz" 1024; then
      log "  ошибка дампа БД"
      remove "$part"
      return 1
    fi
  fi
  if ! { remote files | stream "$part/files.tar.gz"; } || ! finalize "$part/files.tar.gz" 102400; then
    log "  ошибка архива файлов"
    remove "$part"
    return 1
  fi
  move "$part" "$site/$DATE" || {
    log "  не удалось переименовать $DATE.part"; return 1
  }
  # Новая версия на месте — удаляем лишние старые и хвосты упавших запусков.
  list_names "$site" | sort -r | awk -v k="$KEEP" '/^[0-9][0-9][0-9][0-9]-[0-9][0-9]-[0-9][0-9]$/ { if (++n > k) print; next } /\.part$/ { print }' |
    while read -r old; do remove "$site/$old" && log "  удалена старая версия $old"; done
}

log "Старт бэкапа $DATE"
report=()
failed=0
while IFS='|' read -r -u 3 name pfx root cms; do
  [[ -z $name || $name == \#* ]] && continue
  [ $# -gt 0 ] && [[ " $* " != *" $name "* ]] && continue
  log "== $name ($cms)"
  t0=$SECONDS
  if backup_site "$name" "$pfx" "$root" "$cms"; then
    report+=("OK      $name — $(((SECONDS - t0) / 60)) мин")
  else
    report+=("ОШИБКА  $name — см. /var/log/sheer-backup/$DATE.log на VPS")
    failed=1
  fi
done 3<"$DIR/sites.conf"

summary=$(printf '%s\n' "Бэкап $DATE" "${report[@]}")
log "Итог:"$'\n'"$summary"
# Отчёт последнего запуска — рядом с папками сайтов (txt Яндекс принимает без ограничения скорости).
href=$(api GET /resources/upload --data-urlencode "path=$BASE/_отчёт.txt" --data-urlencode overwrite=true | jq -r .href) &&
  curl -sS --fail -o /dev/null -T - "$href" <<<"$summary"
exit "$failed"
