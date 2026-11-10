#!/bin/sh

# 1. Очищаем кэш конфигурации
php artisan config:clear

php artisan storage:link --force

# 2. Создаем файл базы данных SQLite, если его нет
touch /var/www/database/database.sqlite

# 3. Полностью сбрасываем БД, пересоздаем таблицы и накатываем сиды заново
php artisan migrate:fresh --force --seed

# 4. Запускаем обработчик очередей в фоновом режиме (&)
php artisan queue:work --tries=3 --timeout=300 &

# 5. Запускаем основной веб-сервер
php artisan serve --host=0.0.0.0 --port=10000
