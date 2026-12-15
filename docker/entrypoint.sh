#!/usr/bin/env bash
set -e

PORT="${PORT:-10000}"

# Bind Apache to Render's dynamic $PORT
sed -ri "s/Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure runtime storage directories exist & are writable
mkdir -p storage/app/private/dokumen storage/app/private/asuransi \
    storage/framework/cache/data storage/framework/sessions storage/framework/views \
    storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Clear & rebuild caches with runtime environment variables
php artisan config:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Optional incremental migration on startup (safe, never destructive)
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php artisan migrate --force --no-interaction
fi

# Seed essential pages, dropdown references & initial admin (idempotent, zero dummy data)
if [ "${RUN_BASE_SEED:-true}" = "true" ]; then
    php artisan db:seed --class=ProductionBaseSeeder --force --no-interaction
fi

exec apache2-foreground
