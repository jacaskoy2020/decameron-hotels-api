# --- Stage 1: Dependencias Composer ---
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader
COPY . .
RUN rm -f bootstrap/cache/*.php && composer dump-autoload --optimize --no-dev

# --- Stage 2: Runtime ligero PHP 8.3-FPM + Nginx ---
FROM php:8.3-fpm-alpine AS runtime

RUN apk add --no-cache \
    nginx \
    gettext \
    libpq-dev \
    oniguruma-dev \
    && docker-php-ext-install pdo_pgsql pgsql mbstring bcmath opcache \
    && rm -rf /var/cache/apk/*

WORKDIR /var/www/html

COPY --from=vendor /app /var/www/html
COPY docker/nginx.conf.template /etc/nginx/templates/default.conf.template
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

RUN chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache /run/nginx \
    && chown -R www-data:www-data storage bootstrap/cache \
    && rm -f /etc/nginx/http.d/default.conf

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
