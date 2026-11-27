#!/bin/sh
# Runs on every container start: prepare storage, update the database, serve.
set -e

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views \
         storage/logs storage/app/public storage/app/private bootstrap/cache

# APP_KEY: use the host's variable if set; otherwise create one once and keep it
# on the storage volume, so no secret has to be pasted into the dashboard.
if [ -z "$APP_KEY" ]; then
    KEY_FILE=storage/app/private/app.key
    if [ ! -s "$KEY_FILE" ]; then
        php -r 'echo "base64:".base64_encode(random_bytes(32));' > "$KEY_FILE"
        chmod 600 "$KEY_FILE"
    fi
    APP_KEY=$(cat "$KEY_FILE")
    export APP_KEY
fi

php artisan storage:link --force >/dev/null 2>&1 || true
php artisan migrate --force
php artisan db:seed --force          # skipped automatically once demo data exists
php artisan config:cache
php artisan view:cache

exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}"
