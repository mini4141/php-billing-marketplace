# MCP tool server (PHP built-in server with workers). Build from the repo root: docker build -f mcp/Dockerfile .
FROM composer:2.8 AS composer

FROM php:8.3-cli-alpine3.22 AS runtime
COPY --from=composer /usr/bin/composer /usr/bin/composer
WORKDIR /app
ENV COMPOSER_ALLOW_SUPERUSER=1 PHP_CLI_SERVER_WORKERS=4
COPY mcp/composer.json mcp/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress
COPY mcp/ ./
RUN composer dump-autoload --no-dev --classmap-authoritative --no-interaction
EXPOSE 8090
CMD ["php", "-S", "0.0.0.0:8090", "public/index.php"]

FROM runtime AS test
RUN composer install --no-scripts --no-interaction --no-progress && composer dump-autoload
CMD ["vendor/bin/phpunit"]

FROM runtime
