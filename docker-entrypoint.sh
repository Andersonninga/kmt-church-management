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

# Default to SQLite if no DB_CONNECTION is provided
export DB_CONNECTION="${DB_CONNECTION:-sqlite}"
if [ "${DB_CONNECTION}" = "sqlite" ]; then
    mkdir -p /var/www/html/database
    export DB_DATABASE="/var/www/html/database/database.sqlite"
    sed -ri -e 's/^DB_CONNECTION=.*/DB_CONNECTION=sqlite/' .env
    sed -ri -e 's|^DB_DATABASE=.*|DB_DATABASE=/var/www/html/database/database.sqlite|' .env
    touch "${DB_DATABASE}"
fi

php artisan migrate --force --no-interaction
php artisan db:seed --force --no-interaction
php artisan config:clear
php artisan view:clear

# Ensure Apache (www-data) owns and can write to database, storage, and cache AFTER migrate/seed
chown -R www-data:www-data /var/www/html/database /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/database /var/www/html/storage /var/www/html/bootstrap/cache

exec apache2-foreground
