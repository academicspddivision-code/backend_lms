# Based on Render's Laravel example (github.com/render-examples/php-laravel-docker):
# nginx + php-fpm under supervisor, deploy scripts in scripts/ run at container start.
FROM php:8.2.35-fpm-alpine

# System packages and PHP extensions
# gd/zip: dompdf, maatwebsite/excel, intervention/image. pdo_mysql: MySQL / TiDB.
RUN apk add --no-cache bash nginx supervisor ca-certificates \
        libzip icu-libs freetype libjpeg-turbo libpng libwebp \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
        libzip-dev icu-dev freetype-dev libjpeg-turbo-dev libpng-dev libwebp-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql gd zip intl bcmath exif opcache \
    && apk del .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# PHP, php-fpm, nginx and supervisor config
RUN cp /usr/local/etc/php/php.ini-production /usr/local/etc/php/php.ini
COPY conf/php/docker-vars.ini /usr/local/etc/php/conf.d/docker-vars.ini
COPY conf/php/www-overrides.conf /usr/local/etc/php-fpm.d/zz-overrides.conf
COPY conf/nginx/nginx-site.conf /etc/nginx/http.d/default.conf
COPY conf/supervisor/supervisord.conf /etc/supervisord.conf
COPY conf/start.sh /start.sh
RUN chmod +x /start.sh

# Allow composer to run as root
ENV COMPOSER_ALLOW_SUPERUSER 1

WORKDIR /var/www/html
COPY . .

# Install PHP dependencies at build time (the example does it at start; on Render's free
# plan that would slow down every wake-up from sleep).
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress \
    && rm -rf public/storage public/hot public/spa.hot \
    && mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions \
                storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

# Laravel config
ENV APP_ENV production
ENV APP_DEBUG false
ENV LOG_CHANNEL stderr

EXPOSE 3000

CMD ["/start.sh"]
