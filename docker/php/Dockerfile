ARG PHP_VERSION=8.3

FROM node:22-bookworm-slim AS assets

WORKDIR /build
COPY package.json package-lock.json ./
RUN npm ci
COPY resources ./resources
COPY vite.config.js ./
RUN npm run build

FROM php:${PHP_VERSION}-fpm-bookworm AS app

RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && docker-php-ext-install pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/html
COPY . .
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && mkdir -p storage/app/exam-audio \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod 2770 storage/app/exam-audio \
    && mkdir -p /var/lib/jp \
    && ln -s /var/lib/jp/app.env .env
COPY --from=assets /build/public/build ./public/build
COPY --chmod=755 docker/php/entrypoint.sh /usr/local/bin/jp-entrypoint
ENTRYPOINT ["/usr/local/bin/jp-entrypoint"]
CMD ["php-fpm"]

FROM nginx:1.28-alpine AS nginx

COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY public /var/www/html/public
COPY --from=assets /build/public/build /var/www/html/public/build
