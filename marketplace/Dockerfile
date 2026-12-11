# Symfony marketplace API on php-fpm. Build from the repo root: docker build -f marketplace/Dockerfile .
FROM composer:2.8 AS composer

FROM php:8.3-fpm-alpine3.22 AS runtime
RUN apk add --no-cache --virtual .build-deps linux-headers \
 && docker-php-ext-install -j"$(nproc)" pdo_mysql sockets opcache \
 && apk del .build-deps
COPY docker/php/zz-app.conf /usr/local/etc/php-fpm.d/zz-app.conf
COPY docker/php/zz-app.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY --from=composer /usr/bin/composer /usr/bin/composer
WORKDIR /app
ENV APP_ENV=prod COMPOSER_ALLOW_SUPERUSER=1
COPY marketplace/composer.json marketplace/composer.lock marketplace/symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress
COPY marketplace/ ./
RUN composer dump-autoload --no-dev --classmap-authoritative --no-interaction \
 && php bin/console cache:warmup \
 && chown -R www-data:www-data var

# Same image plus dev dependencies, for PHPUnit
FROM runtime AS test
ENV APP_ENV=test
RUN composer install --no-scripts --no-interaction --no-progress && composer dump-autoload
CMD ["vendor/bin/phpunit"]

FROM runtime
