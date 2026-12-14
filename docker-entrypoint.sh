#!/usr/bin/env bash
set -e

PORT="${PORT:-8080}"
sed -ri -e "s/^Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri -e "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

APP_DIR=/var/www/html

# ---------------------------------------------------------------------------
# Persistent data directory.
# Attach a Railway Volume mounted at /data (or set KMT_DATA_DIR) so that the
# SQLite database, uploaded documents and the app key survive redeploys.
# Without a volume, everything inside the container is wiped on each deploy.
# ---------------------------------------------------------------------------
DATA_DIR="${KMT_DATA_DIR:-/data}"
if [ -d "${DATA_DIR}" ]; then
    PERSISTENT=1
    echo "[kmt] Persistent volume found at ${DATA_DIR}"
else
    PERSISTENT=0
    echo "[kmt] WARNING: no persistent volume at ${DATA_DIR}. Data will be LOST on every redeploy."
    echo "[kmt]          Add a Railway Volume mounted at ${DATA_DIR}, or use MySQL (DB_CONNECTION=mysql)."
fi

# Ensure .env exists if Railway env vars are used without a .env file
if [ ! -f .env ]; then
    cp .env.example .env
fi

# APP_KEY: prefer the Railway variable; otherwise keep one stable key on the volume
if [ -z "${APP_KEY}" ]; then
    if [ "${PERSISTENT}" = "1" ] && [ -s "${DATA_DIR}/app_key" ]; then
        export APP_KEY="$(cat "${DATA_DIR}/app_key")"
    elif ! grep -q "^APP_KEY=base64:" .env; then
        php artisan key:generate --force --no-interaction
    fi
    if [ -z "${APP_KEY}" ]; then
        export APP_KEY="$(grep '^APP_KEY=' .env | cut -d= -f2-)"
    fi
    if [ "${PERSISTENT}" = "1" ] && [ ! -s "${DATA_DIR}/app_key" ]; then
        echo "${APP_KEY}" > "${DATA_DIR}/app_key"
    fi
fi

# Uploaded documents (storage/app) live on the volume
if [ "${PERSISTENT}" = "1" ]; then
    mkdir -p "${DATA_DIR}/storage-app"
    if [ ! -L "${APP_DIR}/storage/app" ]; then
        # Copy any placeholder files (e.g. .gitignore) on first run, then replace with a symlink
        cp -an "${APP_DIR}/storage/app/." "${DATA_DIR}/storage-app/" 2>/dev/null || true
        rm -rf "${APP_DIR}/storage/app"
        ln -s "${DATA_DIR}/storage-app" "${APP_DIR}/storage/app"
    fi
    mkdir -p "${DATA_DIR}/storage-app/private" "${DATA_DIR}/storage-app/public"
fi

# Database: SQLite by default (on the volume when available), or MySQL via DB_* variables
export DB_CONNECTION="${DB_CONNECTION:-sqlite}"
if [ "${DB_CONNECTION}" = "sqlite" ]; then
    if [ "${PERSISTENT}" = "1" ]; then
        export DB_DATABASE="${DATA_DIR}/database.sqlite"
    else
        mkdir -p "${APP_DIR}/database"
        export DB_DATABASE="${APP_DIR}/database/database.sqlite"
    fi
    sed -ri -e 's/^DB_CONNECTION=.*/DB_CONNECTION=sqlite/' .env
    sed -ri -e "s|^DB_DATABASE=.*|DB_DATABASE=${DB_DATABASE}|" .env
    touch "${DB_DATABASE}"
fi

# migrate never drops data; seeding only creates the admin if missing (firstOrCreate)
php artisan migrate --force --no-interaction
php artisan db:seed --force --no-interaction
php artisan config:clear
php artisan view:clear

# Ensure Apache (www-data) can write to the database, storage and cache
chown -R www-data:www-data "${APP_DIR}/database" "${APP_DIR}/storage" "${APP_DIR}/bootstrap/cache"
chmod -R 775 "${APP_DIR}/database" "${APP_DIR}/storage" "${APP_DIR}/bootstrap/cache"
if [ "${PERSISTENT}" = "1" ]; then
    chown -R www-data:www-data "${DATA_DIR}"
    chmod -R 775 "${DATA_DIR}"
fi

# Ensure only mpm_prefork is loaded at runtime (guards against Railway/OCI whiteout quirks)
echo "[kmt] Apache MPMs before cleanup:"
ls -la /etc/apache2/mods-enabled/ | grep -i mpm || true
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.* /etc/apache2/mods-enabled/mpm_itk.*
a2enmod mpm_prefork >/dev/null 2>&1 || true
echo "[kmt] Apache MPMs after cleanup:"
ls -la /etc/apache2/mods-enabled/ | grep -i mpm || true
apache2ctl -t || grep -rn "mod_mpm_" /etc/apache2/ 2>/dev/null || true

exec apache2-foreground
