#!/bin/sh
set -eu

cd /var/www/html

# Apply pending Laravel schema migrations at container startup.
# This creates missing application tables/columns; it does not run seeders or drop data.
if [ -n "${DB_HOST:-}" ] && [ -n "${DB_DATABASE:-}" ] && [ -n "${DB_USERNAME:-}" ]; then
    echo "[startup] Applying pending database migrations..."
    php artisan migrate --force --isolated || echo "[startup] Migration command failed; Apache will start and the error will be logged."
else
    echo "[startup] Database environment is incomplete; skipping migrations."
fi

exec apache2-foreground
