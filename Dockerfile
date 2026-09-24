FROM php:8.2-cli

# Установка системных зависимостей, библиотек для GD и драйверов баз данных
RUN apt-get update && apt-get install -y \
    git unzip libpq-dev libzip-dev \
    libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo pdo_pgsql pdo_mysql zip gd

# Установка Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

COPY . .

# Установка зависимостей Laravel
RUN composer install --no-dev --optimize-autoloader

EXPOSE 10000

# Запуск миграций и сервера при старте контейнера
CMD php artisan config:clear && php artisan migrate --force --seed && php artisan serve --host=0.0.0.0 --port=10000
