FROM php:8.4-fpm-alpine

RUN apk add --no-cache \
    git \
    curl \
    unzip \
    icu-dev \
    sqlite-dev \
    linux-headers \
    $PHPIZE_DEPS

RUN docker-php-ext-install \
    pdo_sqlite \
    intl \
    opcache

RUN pecl install xdebug && docker-php-ext-enable xdebug

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY docker/php/php.ini /usr/local/etc/php/conf.d/custom.ini
