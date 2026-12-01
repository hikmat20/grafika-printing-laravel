#!/bin/sh
set -e
cd /var/www/html

[ -f .env ] || cp .env.example .env

# Variabel kosong akan menimpa .env; buang agar key:generate berfungsi.
[ -n "$APP_KEY" ] || unset APP_KEY

# Buat APP_KEY otomatis bila belum ada (simpan APP_KEY di environment agar tetap sama setelah redeploy).
if [ -z "$APP_KEY" ] && ! grep -q '^APP_KEY=base64' .env; then
    php artisan key:generate --force
fi

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    mkdir -p database
    [ -f "${DB_DATABASE:-database/database.sqlite}" ] || touch "${DB_DATABASE:-database/database.sqlite}"
fi

php artisan storage:link --force >/dev/null 2>&1 || true
php artisan migrate --force

# Isi konten contoh sekali saja (saat tabel layanan masih kosong).
if [ "${SEED_ON_BOOT:-true}" = "true" ]; then
    php artisan db:seed --force
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data storage bootstrap/cache database 2>/dev/null || true

exec "$@"
