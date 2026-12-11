#!/bin/sh
set -eu

cd /var/www/html

PORT="${PORT:-80}"
case "$PORT" in
    ''|*[!0-9]*)
        echo "[startup] PORT must be a valid TCP port number; got '$PORT'." >&2
        exit 1
        ;;
esac
if [ "$PORT" -lt 1 ] || [ "$PORT" -gt 65535 ]; then
    echo "[startup] PORT must be between 1 and 65535; got '$PORT'." >&2
    exit 1
fi

# The Vercel Container Runtime routes to $PORT. Update both Apache's listener
# and virtual host instead of relying on the image's default port 80.
sed -i "s/^Listen 80$/Listen $PORT/" /etc/apache2/ports.conf
sed -i "s#<VirtualHost \*:80>#<VirtualHost *:$PORT>#" /etc/apache2/sites-available/000-default.conf

if [ "${APP_ENV:-production}" = "production" ]; then
    for required in APP_KEY DB_HOST DB_DATABASE DB_USERNAME DB_PASSWORD; do
        if [ -z "$(printenv "$required" 2>/dev/null || true)" ]; then
            echo "[startup] Required production environment variable is missing: $required" >&2
            exit 1
        fi
    done
fi

# Start migrations asynchronously so a slow/locked remote database cannot
# prevent Apache from opening $PORT before Vercel's startup deadline. The
# database lock serializes migrations across cold starts. Check
# /health/database before treating the schema as ready.
if [ -n "${DB_HOST:-}" ] && [ -n "${DB_DATABASE:-}" ] && [ -n "${DB_USERNAME:-}" ]; then
    echo "[startup] Starting database migrations in background..."
    (
        if ! php artisan app:migrate-locked; then
            echo "[startup] Migration failed; /health/database will remain unhealthy. Check application logs." >&2
        fi
    ) &
else
    echo "[startup] Database environment is incomplete; skipping migrations."
fi

exec apache2-foreground
