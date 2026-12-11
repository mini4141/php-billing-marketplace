# Yii2 billing app on php-fpm (web) and php-cli (consumer, migrations). Build from the repo root: docker build -f billing/Dockerfile .
FROM composer:2.8 AS composer

FROM php:8.3-fpm-alpine3.22 AS runtime
RUN apk add --no-cache --virtual .build-deps linux-headers \
 && docker-php-ext-install -j"$(nproc)" pdo_mysql sockets opcache \
 && apk del .build-deps
COPY docker/php/zz-app.conf /usr/local/etc/php-fpm.d/zz-app.conf
COPY docker/php/zz-app.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY --from=composer /usr/bin/composer /usr/bin/composer
WORKDIR /app
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY billing/composer.json billing/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress
COPY billing/ ./
RUN composer dump-autoload --no-dev --optimize --no-interaction \
 && mkdir -p runtime web/assets && chown -R www-data:www-data runtime web/assets

FROM runtime AS test
RUN composer install --no-scripts --no-interaction --no-progress && composer dump-autoload
CMD ["vendor/bin/phpunit"]

FROM runtime
