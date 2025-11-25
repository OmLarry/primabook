# ---------- Stage 1: Frontend build (Node) ----------
FROM node:24 AS node_builder
WORKDIR /app/frontend

# copy only lock + package first for better cache
COPY frontend/package*.json ./
RUN npm ci --silent

# copy rest and build
COPY frontend/ ./
RUN npm run build --if-present

# ---------- Stage 2: PHP + Nginx (final) ----------
FROM php:8.2-fpm

# install system deps (nginx + misc)
RUN apt-get update && DEBIAN_FRONTEND=noninteractive apt-get install -y \
    nginx \
    curl \
    git \
    zip \
    unzip \
    supervisor \
    ca-certificates \
    && rm -rf /var/lib/apt/lists/*

# install composer
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# php extensions
RUN docker-php-ext-install pdo pdo_mysql

# create web dir
WORKDIR /var/www/html

# copy backend code
COPY backend/ /var/www/html/

# copy composer json then install
WORKDIR /var/www/html
COPY backend/composer.json backend/composer.lock* ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader || true

# copy rest of backend (if composer files already copied earlier)
COPY backend/ /var/www/html/

# copy built frontend from node stage into public
RUN mkdir -p /var/www/html/public
COPY --from=node_builder /app/frontend/dist/ /var/www/html/public/

# copy nginx config and start script
COPY web/nginx.conf /etc/nginx/nginx.conf
COPY web/start.sh /start.sh
RUN chmod +x /start.sh

# set permissions (non-fatal)
RUN chown -R www-data:www-data /var/www/html || true
RUN chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache || true

EXPOSE 80

# default start script will start php-fpm then start nginx in foreground
CMD ["/start.sh"]
