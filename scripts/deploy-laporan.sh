#!/usr/bin/env bash
# deploy-laporan: tarik kod terbaru dari GitHub dan pasang di server.
#   deploy-laporan           deploy jika ada commit baru
#   deploy-laporan --force   deploy semula walaupun tiada commit baru
#
# Seluruh kerja dalam main() supaya bash baca skrip ini habis dulu sebelum
# git pull menukar fail ini sendiri.

APP_DIR="/var/www/laporan-pegawai-bertugas"
BRANCH="main"
BACKUP_DIR="$HOME/backups/laporan"
BACKUP_SIMPAN=10
DEPLOY_LOG="$APP_DIR/storage/logs/deploy.log"

hijau() { printf '\033[32m%s\033[0m\n' "$*"; }
kuning() { printf '\033[33m%s\033[0m\n' "$*"; }
merah() { printf '\033[31m%s\033[0m\n' "$*"; }
langkah() { printf '\n\033[1;36m==> %s\033[0m\n' "$*"; }

env_val() {
    grep -E "^$1=" .env | tail -1 | cut -d= -f2- | sed -E "s/^\"(.*)\"$/\1/; s/^'(.*)'$/\1/"
}

berubah() {
    # Benar jika mana-mana laluan yang diberi berubah antara commit lama dan baru.
    [ "$FORCE" = 1 ] && return 0
    git diff --quiet "$LAMA" "$BARU" -- "$@" && return 1 || return 0
}

backup_db() {
    local db user pass host port fail
    db=$(env_val DB_DATABASE); user=$(env_val DB_USERNAME); pass=$(env_val DB_PASSWORD)
    host=$(env_val DB_HOST); port=$(env_val DB_PORT)
    mkdir -p "$BACKUP_DIR"
    fail="$BACKUP_DIR/db-$(date +%Y%m%d-%H%M%S)-${LAMA:0:7}.sql"
    MYSQL_PWD="$pass" mysqldump --no-tablespaces --single-transaction \
        -h "${host:-127.0.0.1}" -P "${port:-3306}" -u "$user" "$db" > "$fail"
    tail -1 "$fail" | grep -q 'Dump completed' || { merah "Backup DB tak lengkap: $fail"; return 1; }
    hijau "Backup DB: $fail ($(du -h "$fail" | cut -f1))"
    # Simpan $BACKUP_SIMPAN backup terbaru sahaja.
    ls -1t "$BACKUP_DIR"/db-*.sql 2>/dev/null | tail -n +$((BACKUP_SIMPAN + 1)) | xargs -r rm -f
}

betulkan_permission() {
    # administrator ahli group www-data; tukar fail milik sendiri sahaja (tanpa sudo).
    local saya; saya=$(id -un)
    find storage bootstrap/cache -user "$saya" -exec chgrp www-data {} + 2>/dev/null || true
    find storage bootstrap/cache -user "$saya" -exec chmod ug+rwX {} + 2>/dev/null || true
    find storage bootstrap/cache -type d -user "$saya" -exec chmod g+s {} + 2>/dev/null || true
}

main() {
    set -euo pipefail
    FORCE=0
    [ "${1:-}" = "--force" ] && FORCE=1

    cd "$APP_DIR"

    langkah "Semak GitHub"
    git fetch --quiet origin "$BRANCH"
    LAMA=$(git rev-parse HEAD)
    BARU=$(git rev-parse "origin/$BRANCH")

    if [ "$LAMA" = "$BARU" ] && [ "$FORCE" = 0 ]; then
        hijau "Server dah terkini ($(git log -1 --format='%h %s')). Tiada apa nak deploy."
        echo "Guna 'deploy-laporan --force' untuk deploy semula."
        exit 0
    fi

    if [ -n "$(git status --porcelain --untracked-files=no)" ]; then
        merah "Ada fail diubah terus di server. Deploy dibatalkan supaya perubahan tak hilang:"
        git status --short --untracked-files=no
        echo "Semak dengan: git diff    |  buang dengan: git checkout -- <fail>"
        exit 1
    fi

    if [ "$LAMA" != "$BARU" ]; then
        echo "Commit baru yang akan dipasang:"
        git log --format='  %h  %s  (%an, %cd)' --date=format:'%d/%m %H:%M' "$LAMA..$BARU"
    fi

    langkah "Backup database"
    backup_db

    langkah "Mod penyelenggaraan (pengguna nampak page 'sedang dikemas kini')"
    php artisan down --retry=15 || true
    trap 'php artisan up >/dev/null 2>&1 || true' EXIT

    langkah "Tarik kod"
    git merge --ff-only "origin/$BRANCH"

    if berubah composer.json composer.lock; then
        langkah "composer install"
        composer install --no-dev --optimize-autoloader --no-interaction
    else
        echo "composer: tiada perubahan, langkau."
    fi

    if berubah package.json package-lock.json; then
        langkah "npm ci"
        npm ci --no-audit --no-fund
    fi

    if berubah resources package.json package-lock.json vite.config.js tailwind.config.js postcss.config.js; then
        langkah "npm run build"
        npm run build
    else
        echo "frontend: tiada perubahan, langkau build."
    fi

    langkah "Migration"
    php artisan migrate --force

    langkah "Cache"
    php artisan optimize:clear >/dev/null
    php artisan optimize
    php artisan queue:restart >/dev/null 2>&1 || true

    betulkan_permission

    php artisan up
    trap - EXIT

    echo "$(date '+%Y-%m-%d %H:%M:%S') | ${LAMA:0:7} -> ${BARU:0:7} | $(git log -1 --format='%s') | oleh $(id -un)" >> "$DEPLOY_LOG"

    langkah "Siap"
    hijau "Deploy berjaya: $(git log -1 --format='%h %s')"
    echo "Versi sebelum ni: ${LAMA:0:7}   Backup DB: $BACKUP_DIR"
}

main "$@"
exit
