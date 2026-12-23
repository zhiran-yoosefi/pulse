FROM php:8.4-cli-alpine

RUN apk add --no-cache git unzip libzip-dev oniguruma-dev libxml2-dev postgresql-dev \
 && docker-php-ext-install dom mbstring pdo_pgsql pcntl zip xml

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /workspace
COPY composer.json ./
RUN composer install --no-interaction --prefer-dist --no-progress

COPY . .
CMD ["composer", "test"]
