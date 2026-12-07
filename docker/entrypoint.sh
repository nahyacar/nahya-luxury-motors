#!/bin/sh
set -e

PORT="${PORT:-8080}"
export PORT

echo "[entrypoint] Starting Nahya Luxury Motors on port ${PORT}"

# Render injects $PORT; Apache must listen on it.
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed "s/__PORT__/${PORT}/g" /var/www/html/docker/apache-vhost.conf > /etc/apache2/sites-available/000-default.conf

cd /var/www/html

mkdir -p storage/app/public storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Cache the framework configuration from the container environment.
php artisan config:clear >/dev/null 2>&1 || true
php artisan config:cache
php artisan route:cache
php artisan view:cache || true

# Apply schema changes. Cold starts repeat this as a no-op.
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    echo "[entrypoint] Running database migrations"
    php artisan migrate --force --no-interaction || echo "[entrypoint] WARNING: migrations failed, continuing so the container can report errors"
fi

# Optional one-time demo data load on an empty database.
if [ "${SEED_DATABASE:-false}" = "true" ]; then
    echo "[entrypoint] Seeding database"
    php artisan db:seed --force --no-interaction || echo "[entrypoint] WARNING: seeding failed"
fi

echo "[entrypoint] Starting Apache"
exec apache2-foreground
