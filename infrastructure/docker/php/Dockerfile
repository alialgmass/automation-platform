FROM php:8.3-cli-alpine

ARG COMPOSER_VERSION=2

RUN apk add --no-cache \
    git \
    icu-dev \
    libpq-dev \
    libzip-dev \
    oniguruma-dev \
    unzip \
    $PHPIZE_DEPS \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        intl \
        mbstring \
        pdo_pgsql \
        zip \
    && apk del $PHPIZE_DEPS

COPY --from=composer:${COMPOSER_VERSION} /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY apps/api/composer.json apps/api/composer.lock ./apps/api/

RUN composer install \
    --working-dir=apps/api \
    --no-interaction \
    --prefer-dist \
    --no-dev \
    --no-scripts \
    --no-autoloader

COPY . .

RUN composer install \
    --working-dir=apps/api \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader

WORKDIR /var/www/html/apps/api

CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
