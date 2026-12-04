#!/usr/bin/env bash
# check-laporan: tunjuk versi yang sedang live, bila last deploy, dan sama ada GitHub ada update.

APP_DIR="/var/www/laporan-pegawai-bertugas"
BRANCH="main"
DEPLOY_LOG="$APP_DIR/storage/logs/deploy.log"

hijau() { printf '\033[32m%s\033[0m\n' "$*"; }
kuning() { printf '\033[33m%s\033[0m\n' "$*"; }
merah() { printf '\033[31m%s\033[0m\n' "$*"; }
tajuk() { printf '\n\033[1;36m== %s ==\033[0m\n' "$*"; }

cd "$APP_DIR" || { merah "Folder $APP_DIR tak jumpa"; exit 1; }

tajuk "Versi yang live di server"
git log -1 --format='Commit  : %h%nMesej   : %s%nOleh    : %an%nDicommit: %cd' --date=format:'%d/%m/%Y %H:%M'

tajuk "Deploy terakhir"
if [ -s "$DEPLOY_LOG" ]; then
    tail -5 "$DEPLOY_LOG" | tac | sed 's/^/  /'
else
    kuning "  Belum ada rekod (rekod bermula selepas deploy-laporan pertama)."
fi

tajuk "Banding dengan GitHub"
if git fetch --quiet origin "$BRANCH" 2>/dev/null; then
    belum=$(git rev-list --count "HEAD..origin/$BRANCH")
    if [ "$belum" = 0 ]; then
        hijau "  Terkini. Server sama dengan GitHub."
    else
        kuning "  Ada $belum commit di GitHub yang belum dideploy:"
        git log --format='    %h  %s  (%an, %cd)' --date=format:'%d/%m %H:%M' "HEAD..origin/$BRANCH"
        echo "  Jalankan: deploy-laporan"
    fi
else
    merah "  Tak dapat hubungi GitHub."
fi

ubah=$(git status --porcelain --untracked-files=no)
if [ -n "$ubah" ]; then
    kuning "  Fail diubah terus di server (akan halang deploy):"
    echo "$ubah" | sed 's/^/    /'
fi

tajuk "Database"
pending=$(php artisan migrate:status --pending 2>/dev/null | grep -c Pending || true)
if [ "$pending" = 0 ]; then
    hijau "  Semua migration dah dijalankan."
else
    kuning "  $pending migration belum dijalankan."
fi

tajuk "Website"
kod=$(curl -s -o /dev/null -w '%{http_code}' --max-time 10 http://127.0.0.1/login)
case "$kod" in
    200) hijau "  http://10.28.140.175 OK (HTTP 200)" ;;
    503) kuning "  Dalam mod penyelenggaraan (HTTP 503). Kalau deploy dah habis: php artisan up" ;;
    *)   merah "  Masalah: HTTP $kod. Semak: tail -30 $APP_DIR/storage/logs/laravel.log" ;;
esac
echo
