# Build frontend assets with a Node version supported by Vite.
FROM node:22-bookworm-slim AS frontend

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci \
    && ROLLDOWN_VERSION=$(node -p "require('./node_modules/rolldown/package.json').version") \
    && npm install --no-save --package-lock=true --no-audit --no-fund "@rolldown/binding-linux-x64-gnu@$ROLLDOWN_VERSION"

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
RUN npm run build

# Install only production PHP dependencies in a disposable build stage.
FROM php:8.4-cli-bookworm AS app-dependencies

RUN apt-get update \
    && apt-get install -y --no-install-recommends libcurl4-openssl-dev libonig-dev libpq-dev libicu-dev unzip \
    && docker-php-ext-install -j"$(nproc)" curl intl mbstring opcache pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --no-scripts \
    --no-autoloader

COPY . .

RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/public bootstrap/cache \
    && composer dump-autoload --no-dev --no-interaction --optimize --no-scripts \
    && php artisan package:discover --ansi

# Keep the final image limited to the Apache/PHP runtime and production assets.
FROM php:8.4-apache-bookworm AS runtime

RUN apt-get update \
    && apt-get install -y --no-install-recommends libcurl4 libonig5 libpq5 libicu72 libcurl4-openssl-dev libonig-dev libpq-dev libicu-dev \
    && docker-php-ext-install -j"$(nproc)" curl intl mbstring opcache pdo_pgsql \
    && apt-mark manual libcurl4 libonig5 libpq5 libicu72 \
    && apt-get purge -y --auto-remove libcurl4-openssl-dev libonig-dev libpq-dev libicu-dev \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public \
    APP_ENV=production \
    APP_DEBUG=false \
    DB_CONNECTION=pgsql \
    DB_SSLMODE=require \
    SESSION_DRIVER=database \
    CACHE_STORE=database \
    QUEUE_CONNECTION=database \
    FILESYSTEM_DISK=local \
    LOG_CHANNEL=stderr \
    LOG_LEVEL=info
WORKDIR /var/www/html

COPY . .
COPY --from=app-dependencies /var/www/html/vendor ./vendor
COPY --from=app-dependencies /var/www/html/bootstrap/cache ./bootstrap/cache
COPY --from=frontend /app/public/build ./public/build
COPY docker/render-entrypoint.sh /usr/local/bin/render-entrypoint

RUN sed -ri "s!/var/www/html!${APACHE_DOCUMENT_ROOT}!g" /etc/apache2/sites-available/000-default.conf \
    && printf '\n<Directory %s>\n    AllowOverride All\n    Require all granted\n</Directory>\n' "$APACHE_DOCUMENT_ROOT" >> /etc/apache2/apache2.conf \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/public bootstrap/cache \
    && chmod +x /usr/local/bin/render-entrypoint \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 10000

CMD ["/usr/local/bin/render-entrypoint"]
