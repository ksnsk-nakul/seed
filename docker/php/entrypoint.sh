#!/bin/sh

set -eu

cd /var/www/html

# The storage directory is often a volume, so make sure the framework's
# writable paths exist before anything else runs.
mkdir -p \
    bootstrap/cache \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs

if [ "$(id -u)" = "0" ]; then
    chown -R www-data:www-data bootstrap/cache storage
fi

# The browser installer writes the database and service settings to .env on
# first run, so make sure the file exists and is writable by PHP-FPM.
if [ ! -f .env ]; then
    touch .env
fi

if [ "$(id -u)" = "0" ]; then
    chown www-data:www-data .env
fi

run_as_www() {
    if [ "$(id -u)" = "0" ]; then
        gosu www-data "$@"
    else
        "$@"
    fi
}

if [ "${APP_ENV:-production}" = "production" ]; then
    run_as_www php artisan config:cache
    run_as_www php artisan route:cache
    run_as_www php artisan view:cache
    run_as_www php artisan event:cache
fi

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    run_as_www php artisan migrate --force
fi

if [ "$(id -u)" = "0" ]; then
    exec gosu www-data "$@"
fi

exec "$@"
