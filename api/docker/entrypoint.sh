#!/bin/sh
set -e

cd /var/www/html

if [ ! -f .env ]; then
  cp .env.example .env
fi

KEY_DIR="storage/app/keys"
KEY_FILE="${KEY_DIR}/app_key"
mkdir -p "$KEY_DIR"

if [ -z "$APP_KEY" ] || [ "$APP_KEY" = "base64:" ]; then
  if [ -f "$KEY_FILE" ] && [ -s "$KEY_FILE" ]; then
    export APP_KEY="$(cat "$KEY_FILE")"
    echo "Loaded persisted APP_KEY"
  else
    export APP_KEY="$(php -r "echo 'base64:'.base64_encode(random_bytes(32));")"
    printf '%s' "$APP_KEY" > "$KEY_FILE"
    echo "Generated and persisted APP_KEY"
  fi
fi

mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
touch database/database.sqlite
chown -R www-data:www-data storage bootstrap/cache database || true

php artisan config:clear >/dev/null 2>&1 || true
php artisan route:clear >/dev/null 2>&1 || true

exec "$@"
