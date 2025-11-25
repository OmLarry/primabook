#!/usr/bin/env bash
set -euo pipefail

# start.sh - bootstrap script untuk container "web" (PHP-FPM + frontend build + nginx)
# - Jalankan composer install bila vendor belum ada
# - Generate APP_KEY bila kosong
# - Set permission storage & cache
# - Build frontend kalau belum ada build output
# - (Optional) jalankan migration bila AUTO_MIGRATE=true
# - Mulai php-fpm (daemon) dan nginx (foreground)
#
# Environment variables (opsional):
#  - AUTO_MIGRATE=true    -> jalankan `php artisan migrate --force` saat start
#  - QUEUE_WORKER=true    -> jalankan `php artisan queue:work` di background
#  - APP_ENV, DB_...      -> digunakan oleh Laravel seperti biasa

echo "[$(date +'%Y-%m-%d %H:%M:%S')] Starting container bootstrap..."

# masuk ke folder laravel
if [ -d "/var/www/html" ]; then
  cd /var/www/html
else
  echo "ERROR: /var/www/html not found"
  exec nginx -g 'daemon off;'
fi

# --- Composer dependencies (idempotent)
if [ ! -d "vendor" ]; then
  echo "[$(date +'%H:%M:%S')] vendor/ not found -> running composer install (may take a while)..."
  # try a safe composer install; ignore failures to not crash container if offline
  composer install --no-interaction --prefer-dist --optimize-autoloader || true
else
  echo "[$(date +'%H:%M:%S')] vendor/ exists -> skipping composer install"
fi

# --- APP_KEY generate if missing (non-destructive)
if [ -f artisan ]; then
  if php artisan key:generate --show > /dev/null 2>&1; then
    # key exists or generate succeeded; nothing to do
    :
  else
    echo "[$(date +'%H:%M:%S')] Generating APP_KEY..."
    php artisan key:generate || true
  fi
fi

# --- Permissions (storage / cache)
echo "[$(date +'%H:%M:%S')] Setting permissions for storage and bootstrap/cache..."
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
chmod -R 775 storage bootstrap/cache 2>/dev/null || true

# --- Build frontend if missing
# Assumption: frontend source is at /app/frontend (COPY in Dockerfile)
if [ -d "/app/frontend" ]; then
  if [ ! -d "/var/www/html/public" ] || [ ! -f "/var/www/html/public/index.html" ]; then
    echo "[$(date +'%H:%M:%S')] Frontend build not found -> building frontend..."
    # safe build; try to reuse local node_modules (if volume mounted)
    cd /app/frontend
    # install deps if node_modules missing
    if [ ! -d "node_modules" ]; then
      npm install --silent --no-audit --no-fund || true
    fi
    # build (ignore errors so container doesn't die unexpectedly)
    npm run build --if-present || true

    # copy build to public folder
    mkdir -p /var/www/html/public
    # remove old static files except .htaccess if any
    rm -rf /var/www/html/public/* || true
    cp -r dist/* /var/www/html/public/ 2>/dev/null || true
    cd /var/www/html
  else
    echo "[$(date +'%H:%M:%S')] Frontend already built -> skipping build"
  fi
fi

# --- Optional: run migrations automatically (set AUTO_MIGRATE=true when desired)
if [ "${AUTO_MIGRATE:-false}" = "true" ]; then
  echo "[$(date +'%H:%M:%S')] AUTO_MIGRATE=true -> running migrations (force)..."
  php artisan migrate --force || echo "Migration failed (continuing)..."
fi

# --- Optional: seeders (not default) - enable by setting AUTO_SEED=true
if [ "${AUTO_SEED:-false}" = "true" ]; then
  echo "[$(date +'%H:%M:%S')] AUTO_SEED=true -> running db:seed..."
  php artisan db:seed --force || echo "Seeding failed (continuing)..."
fi

# --- Start PHP-FPM (daemonized)
echo "[$(date +'%H:%M:%S')] Starting php-fpm..."
# try daemonize; fallback to foreground if option differs across images
if command -v php-fpm >/dev/null 2>&1; then
  php-fpm -D || php-fpm --daemonize || true
else
  echo "php-fpm binary not found!"
fi

# --- Start queue worker in background if requested
if [ "${QUEUE_WORKER:-false}" = "true" ]; then
  echo "[$(date +'%H:%M:%S')] Starting Laravel queue worker in background..."
  # use --sleep/--tries/--timeout options to avoid runaway processes
  nohup php artisan queue:work --sleep=3 --tries=3 --timeout=90 >/var/log/queue-worker.log 2>&1 &
fi

# --- Finally start nginx in foreground (so container PID 1 is nginx)
echo "[$(date +'%H:%M:%S')] Starting nginx (foreground)..."
exec nginx -g 'daemon off;'
