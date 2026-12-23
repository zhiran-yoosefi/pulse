FROM php:8.4-cli-alpine

RUN apk add --no-cache git unzip oniguruma-dev libxml2-dev postgresql-dev \
 && docker-php-ext-install dom mbstring xml pdo_pgsql

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /workspace
COPY composer.json phpunit.xml phpstan.neon ./
COPY src ./src
COPY tests ./tests
RUN composer install --no-interaction --prefer-dist --no-progress

CMD ["composer", "test"]
