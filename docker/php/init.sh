#!/bin/sh
set -e

# simple init script for laravel container
# run composer install if vendor missing, migrate if needed, set permissions, then start php-fpm

cd /var/www/html

# if composer not yet installed or vendor missing, install (safe & idempotent)
if [ ! -d "vendor" ]; then
  echo "Installing composer dependencies..."
  composer install --no-interaction --prefer-dist --optimize-autoloader || true
fi

# set app key if missing (optional)
if [ -f artisan ] && [ -z "$(php artisan key:generate --show 2>/dev/null || true)" ]; then
  php artisan key:generate || true
fi

# permissions
chown -R www-data:www-data storage bootstrap/cache || true
chmod -R 775 storage bootstrap/cache || true

# run migrations optionally (commented out if not desired automatically)
# php artisan migrate --force

# finally, exec php-fpm so PID 1 is php-fpm
exec php-fpm
