FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --optimize-autoloader

FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci

COPY vite.config.js postcss.config.js tailwind.config.js ./
COPY resources ./resources
COPY public ./public
COPY --from=vendor /app/vendor/laravel/framework/src/Illuminate/Pagination/resources/views ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views

ARG VITE_FIREBASE_API_KEY=""
ARG VITE_FIREBASE_AUTH_DOMAIN="dacs3-anchin-go.firebaseapp.com"
ARG VITE_FIREBASE_PROJECT_ID="dacs3-anchin-go"
ARG VITE_FIREBASE_APP_ID=""
ARG VITE_APP_NAME="FoodHub"

ENV VITE_FIREBASE_API_KEY=$VITE_FIREBASE_API_KEY \
    VITE_FIREBASE_AUTH_DOMAIN=$VITE_FIREBASE_AUTH_DOMAIN \
    VITE_FIREBASE_PROJECT_ID=$VITE_FIREBASE_PROJECT_ID \
    VITE_FIREBASE_APP_ID=$VITE_FIREBASE_APP_ID \
    VITE_APP_NAME=$VITE_APP_NAME

RUN npm run build

FROM php:8.3-apache

RUN docker-php-ext-install opcache bcmath \
    && a2enmod rewrite headers \
    && printf "<IfModule mpm_prefork_module>\n\tStartServers 2\n\tMinSpareServers 2\n\tMaxSpareServers 4\n\tMaxRequestWorkers 16\n\tMaxConnectionsPerChild 500\n</IfModule>\n" > /etc/apache2/conf-enabled/mpm-tuning.conf

COPY docker/opcache.ini /usr/local/etc/php/conf.d/opcache.ini
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

COPY . .
COPY --from=vendor /app/vendor /var/www/html/vendor
COPY --from=assets /app/public/build /var/www/html/public/build
COPY docker/render-entrypoint.sh /usr/local/bin/render-entrypoint.sh

RUN sed -i 's/\r$//' /usr/local/bin/render-entrypoint.sh \
    && chmod +x /usr/local/bin/render-entrypoint.sh \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache \
        /etc/apache2/ports.conf \
        /etc/apache2/sites-available/000-default.conf \
        /var/run/apache2 \
        /var/lock/apache2 \
        /var/log/apache2

ENV PORT=8080
EXPOSE 8080

USER www-data

ENTRYPOINT ["/usr/local/bin/render-entrypoint.sh"]
