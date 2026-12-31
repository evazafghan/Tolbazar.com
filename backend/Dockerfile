# syntax=docker/dockerfile:1.7
# TolBazar API images (NAMECHEAP_DEPLOYMENT.md "Application deploy step"). Build context: backend/.
#
#   docker build --target api      -t tolbazar-api      backend/   # php-fpm: api, queue, scheduler, migrate
#   docker build --target api-http -t tolbazar-api-http backend/   # nginx in front of php-fpm, serves /storage/media
#
# No secrets in the image: every setting comes from the container environment at run time.

ARG PHP_IMAGE=php:8.3-fpm-alpine3.25
ARG NGINX_IMAGE=nginxinc/nginx-unprivileged:1.27-alpine

# ---------- PHP with the extensions the API uses ----------
FROM ${PHP_IMAGE} AS php
# GD with JPEG, WebP and AVIF (ImageProcessor renditions), exif (photo orientation), intl, PostgreSQL,
# phpredis (cache, queues, rate limits), pcntl (queue worker signals), bcmath (money maths), opcache.
# icu-data-full: Alpine's icu-libs brings English locale data only (icu-data-en), so formatting money in
# Pashto or Dari (MoneyPresenter, ps_AF / fa_AF) failed with a server error on every such API response.
RUN set -eux; \
    apk add --no-cache icu-libs icu-data-full libpq libpng libjpeg-turbo libwebp libavif freetype fcgi; \
    apk add --no-cache --virtual .build-deps $PHPIZE_DEPS icu-dev postgresql-dev libpng-dev libjpeg-turbo-dev \
        libwebp-dev libavif-dev freetype-dev linux-headers; \
    docker-php-ext-configure gd --with-jpeg --with-webp --with-avif --with-freetype; \
    docker-php-ext-install -j"$(nproc)" pdo_pgsql pgsql intl gd exif pcntl bcmath opcache; \
    pecl install redis-6.3.0; \
    docker-php-ext-enable redis; \
    apk del .build-deps; \
    rm -rf /tmp/pear ~/.pearrc; \
    php -r 'exit(gd_info()["WebP Support"] && gd_info()["JPEG Support"] ? 0 : 1);'
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"; \
    rm -f /usr/local/etc/php-fpm.d/*
COPY docker/php/tolbazar.ini "$PHP_INI_DIR/conf.d/zz-tolbazar.ini"
COPY docker/php/fpm-pool.conf /usr/local/etc/php-fpm.d/tolbazar.conf

# ---------- Composer dependencies (no dev packages) ----------
FROM php AS vendor
COPY --from=composer:2.8 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-interaction \
    && php artisan package:discover --ansi \
    && rm -rf tests storage/logs/* storage/framework/*/* bootstrap/cache/*.php.tmp

# ---------- API (php-fpm; also runs the queue worker, the scheduler and one-off commands) ----------
FROM php AS api
WORKDIR /app
COPY --from=vendor --chown=www-data:www-data /app /app
COPY --chmod=0755 docker/entrypoint.sh /usr/local/bin/tolbazar-entrypoint
COPY docker/worker-health.php /usr/local/bin/tolbazar-worker-health.php
# Persistent files live on one volume mounted at /app/storage/app (photos, verification documents);
# the directories exist in the image so a new volume starts with the right owner.
RUN set -eux; \
    mkdir -p storage/app/public/media storage/app/private/documents storage/framework/cache/data \
        storage/framework/sessions storage/framework/views storage/logs bootstrap/cache; \
    ln -sfn ../storage/app/public public/storage; \
    chown -R www-data:www-data storage bootstrap/cache
USER www-data
ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr LOG_STACK=stderr PHP_FPM_MAX_CHILDREN=10
EXPOSE 9000
ENTRYPOINT ["tolbazar-entrypoint"]
CMD ["php-fpm", "--nodaemonize"]
HEALTHCHECK --interval=15s --timeout=5s --start-period=20s --retries=3 \
    CMD SCRIPT_NAME=/fpm-ping SCRIPT_FILENAME=/fpm-ping REQUEST_METHOD=GET cgi-fcgi -bind -connect 127.0.0.1:9000 | grep -q pong || exit 1

# ---------- HTTP in front of php-fpm ----------
FROM ${NGINX_IMAGE} AS api-http
COPY docker/nginx/api.conf.template /etc/nginx/templates/default.conf.template
COPY --from=api /app/public /app/public
ENV PHP_FPM_HOST=php
EXPOSE 8000
HEALTHCHECK --interval=15s --timeout=5s --retries=3 CMD wget -qO- http://127.0.0.1:8000/nginx-health | grep -q ok || exit 1
