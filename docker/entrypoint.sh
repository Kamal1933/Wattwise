#!/bin/sh
set -e
cd /var/www/html

# Apache mendengarkan port yang diberikan Render
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf

# APP_KEY dibuat otomatis kalau belum diisi di Render
if [ -z "$APP_KEY" ]; then
    export APP_KEY="base64:$(head -c 32 /dev/urandom | base64)"
    echo "APP_KEY tidak diatur, memakai kunci sementara."
fi

# Database SQLite baru setiap kali server dinyalakan (data demo)
DB_FILE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
if [ ! -f "$DB_FILE" ]; then
    touch "$DB_FILE"
    php artisan migrate --force
    php artisan db:seed --force
else
    php artisan migrate --force
fi
chown -R www-data:www-data "$(dirname "$DB_FILE")" storage bootstrap/cache

php artisan storage:link || true
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec "$@"
