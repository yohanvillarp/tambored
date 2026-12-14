FROM webdevops/php-nginx:8.4@sha256:0b19ecdfcaab7cbced47f262e5ae7731bb44e68c7a064afb9e7cd36b6986006d

RUN apt-get update \
    && apt-get install -y --no-install-recommends ffmpeg poppler-utils \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app

COPY composer.json composer.lock ./
COPY packages ./packages
COPY config/sites ./config/sites
COPY public/favicon.ico ./public/favicon.ico
COPY deploy/nginx.production.conf /opt/docker/etc/nginx/vhost.common.d/10-log.conf
COPY deploy/php-opcache.ini /usr/local/etc/php/conf.d/zz-cauce-opcache.ini

RUN COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && php vendor/bin/typo3 asset:publish \
    && mkdir -p /app/public/fileadmin /app/public/typo3temp /app/var/caucereports \
    && chown -R application:application /app/public/fileadmin /app/public/typo3temp /app/var

COPY deploy/settings.production.php ./config/system/settings.php
