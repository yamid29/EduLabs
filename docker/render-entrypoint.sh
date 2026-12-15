#!/bin/sh
set -eu

port="${PORT:-10000}"

case "$port" in
    ''|*[!0-9]*)
        echo "PORT must contain only a numeric port value." >&2
        exit 1
        ;;
esac

if [ "${DB_CONNECTION:-}" != "pgsql" ]; then
    echo "DB_CONNECTION must be pgsql for the Supabase deployment." >&2
    exit 1
fi

: "${APP_KEY:?APP_KEY must be configured in the Render environment.}"

if [ -z "${DB_URL:-}" ]; then
    : "${DB_HOST:?DB_HOST must be configured in the Render environment.}"
    : "${DB_DATABASE:?DB_DATABASE must be configured in the Render environment.}"
    : "${DB_USERNAME:?DB_USERNAME must be configured in the Render environment.}"
    : "${DB_PASSWORD:?DB_PASSWORD must be configured in the Render environment.}"
fi

php artisan migrate --force

sed -i -E "s/^Listen [0-9]+$/Listen ${port}/" /etc/apache2/ports.conf
sed -i -E "s/<VirtualHost \\*:[0-9]+>/<VirtualHost *:${port}>/" /etc/apache2/sites-available/000-default.conf

exec apache2-foreground
