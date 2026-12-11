#!/bin/sh
set -eu

cd /var/www/html

if [ "${APP_ENV:-production}" = "production" ]; then
    for required in APP_KEY DB_HOST DB_DATABASE DB_USERNAME DB_PASSWORD; do
        if [ -z "$(printenv "$required" 2>/dev/null || true)" ]; then
            echo "[startup] Required production environment variable is missing: $required" >&2
            exit 1
        fi
    done
fi

# Apply pending Laravel schema migrations before serving requests. PostgreSQL
# uses a database advisory lock so simultaneous Vercel cold starts serialize;
# this does not run seeders or drop data.
if [ -n "${DB_HOST:-}" ] && [ -n "${DB_DATABASE:-}" ] && [ -n "${DB_USERNAME:-}" ]; then
    echo "[startup] Applying pending database migrations..."
    php artisan app:migrate-locked
else
    echo "[startup] Database environment is incomplete; skipping migrations."
fi

exec apache2-foreground
