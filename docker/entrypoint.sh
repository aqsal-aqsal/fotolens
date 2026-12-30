#!/bin/sh
set -e

PORT="${PORT:-8080}"

sed -ri "s/Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_FILE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    mkdir -p "$(dirname "$DB_FILE")"
    if [ ! -f "$DB_FILE" ]; then
        touch "$DB_FILE"
    fi
    chown -R www-data:www-data "$(dirname "$DB_FILE")"
    chmod 750 "$(dirname "$DB_FILE")"
    chmod 640 "$DB_FILE"
fi

if [ -z "$APP_KEY" ]; then
    echo "WARNING: APP_KEY is empty. Generating an ephemeral APP_KEY for this container..."
    export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
fi

php artisan storage:link --force --no-interaction || true
php artisan migrate --force --no-interaction
php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ] && [ -f "${DB_DATABASE:-/var/www/html/database/database.sqlite}" ]; then
    chown www-data:www-data "${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    chmod 600 "${DB_DATABASE:-/var/www/html/database/database.sqlite}"
fi

exec apache2-foreground
