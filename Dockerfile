FROM php:8.2-cli

# Установка системных зависимостей, библиотек для GD и драйверов БД (добавлен libsqlite3-dev и pdo_sqlite)
RUN apt-get update && apt-get install -y \
    git unzip libpq-dev libzip-dev libsqlite3-dev \
    libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo pdo_sqlite pdo_pgsql pdo_mysql zip gd

# Установка Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

COPY . .

# Установка зависимостей Laravel
RUN composer install --no-dev --optimize-autoloader

# Делаем скрипт запуска исполняемым
RUN chmod +x start.sh

EXPOSE 10000

# Запускаем наш скрипт
CMD ["/bin/sh", "start.sh"]
