FROM php:8.2-fpm

# Install dependencies
RUN apt-get update && apt-get install -y \
    zip unzip git curl libpng-dev libjpeg-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo pdo_mysql gd

# Install composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# copy init script into image
COPY init.sh /usr/local/bin/init.sh
RUN chmod +x /usr/local/bin/init.sh

# set entrypoint to our init script
ENTRYPOINT ["/usr/local/bin/init.sh"]
# if you want, expose or default cmd not needed since ENTRYPOINT execs php-fpm


WORKDIR /var/www/html
