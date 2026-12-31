FROM php:8.5-fpm-alpine

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

RUN apk add --no-cache libpq libzip \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS libpq-dev libzip-dev linux-headers \
    && docker-php-ext-install pcntl pdo_pgsql zip \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .build-deps

COPY start.sh /usr/local/bin/start-app

ENV COMPOSER_HOME=/tmp/composer

WORKDIR /var/www/html
CMD ["start-app"]
