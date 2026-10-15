FROM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts
COPY resources resources
COPY public public
COPY vite.config.js tailwind.config.js postcss.config.js ./
COPY tools tools
RUN npm run build

FROM composer:2.7 AS dependencies
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --prefer-dist --no-interaction --optimize-autoloader \
    --ignore-platform-req=ext-gd --ignore-platform-req=ext-intl --ignore-platform-req=ext-bcmath

FROM php:8.3-apache-bookworm
WORKDIR /var/www/html
RUN apt-get update && apt-get install -y --no-install-recommends libfreetype6-dev libicu-dev libjpeg62-turbo-dev libpng-dev libzip-dev unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" bcmath gd intl pdo_mysql zip \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/* \
    && sed -ri 's!DocumentRoot /var/www/html!DocumentRoot /var/www/html/public!' /etc/apache2/sites-available/000-default.conf
COPY --from=dependencies /app/vendor ./vendor
COPY . .
RUN php -l app/Services/ClubJapoVehicleCollection.php \
    && php -l app/Http/Controllers/ClubJapoVehicleController.php \
    && php -l app/Http/Controllers/RoleController.php \
    && php -l app/Http/Controllers/TicketController.php \
    && php -l app/Http/Requests/TicketCheckoutRequest.php \
    && php -l database/migrations/2026_09_25_000000_add_vehicle_public_id_to_sales_table.php
COPY --from=assets /app/public/build ./public/build
RUN mkdir -p storage/logs storage/app/temp storage/framework/cache/data storage/framework/cache/htmlpurifier storage/framework/sessions \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod +x docker/cloud-run-entrypoint.sh
ENTRYPOINT ["docker/cloud-run-entrypoint.sh"]
