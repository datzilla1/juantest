#!/bin/sh
set -eu

port="${PORT:-10000}"
sed -ri "s/^Listen [0-9]+/Listen ${port}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${port}>/" /etc/apache2/sites-available/000-default.conf

# Render's generateValue supplies a random string, while Laravel requires a
# 32-byte encryption key (normally represented as base64:...). Derive a
# stable Laravel-compatible key from that generated value without exposing it.
if [ -n "${APP_KEY:-}" ]; then
    case "$APP_KEY" in
        base64:*)
            key_payload="${APP_KEY#base64:}"
            decoded_length="$(printf '%s' "$key_payload" | base64 -d 2>/dev/null | wc -c | tr -d ' ')"
            if [ "$decoded_length" != "32" ]; then
                APP_KEY="base64:$(printf '%s' "$APP_KEY" | sha256sum | cut -d ' ' -f1 | xxd -r -p | base64 -w 0)"
                export APP_KEY
            fi
            ;;
        *)
            if [ "${#APP_KEY}" != "32" ]; then
                APP_KEY="base64:$(printf '%s' "$APP_KEY" | sha256sum | cut -d ' ' -f1 | xxd -r -p | base64 -w 0)"
                export APP_KEY
            fi
            ;;
    esac
fi

mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php artisan migrate --force
fi

php artisan config:cache
php artisan view:cache
php artisan storage:link || true

exec "$@"
