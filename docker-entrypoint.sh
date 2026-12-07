#!/usr/bin/env bash
set -e

PORT="${PORT:-8080}"
sed -ri -e "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri -e "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure .env exists if Railway env vars are used without a .env file
if [ ! -f .env ]; then
    cp .env.example .env
fi

# Generate APP_KEY if missing from environment
if [ -z "${APP_KEY}" ] && ! grep -q "^APP_KEY=base64:" .env; then
    php artisan key:generate --force --no-interaction
fi

# Default to SQLite if no DB_CONNECTION is provided, or use Railway's MySQL variables
export DB_CONNECTION="${DB_CONNECTION:-sqlite}"
if [ "${DB_CONNECTION}" = "sqlite" ]; then
    mkdir -p database
    touch database/database.sqlite
    chown -R www-data:www-data database
fi

php artisan migrate --force --no-interaction
php artisan db:seed --force --no-interaction
php artisan config:clear
php artisan view:clear

chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
