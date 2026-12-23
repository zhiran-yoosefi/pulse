FROM php:8.4-cli-alpine
RUN apk add --no-cache git unzip postgresql-dev libzip-dev $PHPIZE_DEPS \
 && docker-php-ext-install pdo_pgsql pcntl zip \
 && pecl install redis && docker-php-ext-enable redis
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY composer.json ./
RUN composer install --no-interaction --prefer-dist || true
COPY . .
CMD ["php", "artisan", "serve", "--host=0.0.0.0"]