FROM node:22-alpine AS frontend
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY resources ./resources
COPY public ./public
COPY vite.config.js ./
RUN npm run build

FROM composer:2 AS dependencies
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --prefer-dist --optimize-autoloader

FROM php:8.4-apache-bookworm AS runtime
ENV APP_ENV=production APP_DEBUG=false PORT=10000
RUN apt-get update && apt-get install -y --no-install-recommends \
        libfreetype6-dev libicu-dev libjpeg62-turbo-dev libonig-dev libpng-dev libpq-dev libzip-dev supervisor unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" bcmath gd intl mbstring opcache pdo_pgsql zip \
    && a2enmod expires headers rewrite \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
COPY . .
COPY --from=dependencies /app/vendor ./vendor
COPY --from=frontend /app/public/build ./public/build
COPY deployment/render/apache-ports.conf /etc/apache2/ports.conf
COPY deployment/render/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY deployment/render/opcache.ini /usr/local/etc/php/conf.d/99-kaay-niam.ini
COPY deployment/render/supervisord.conf /etc/supervisor/conf.d/kaay-niam.conf
COPY deployment/render/start.sh /usr/local/bin/kaay-niam-start
RUN chmod +x /usr/local/bin/kaay-niam-start \
    && mkdir -p storage/app/public storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache
EXPOSE 10000
ENTRYPOINT ["/usr/local/bin/kaay-niam-start"]
