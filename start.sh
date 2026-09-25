#!/bin/sh

# 1. Очищаем кэш конфигурации
php artisan config:clear

php artisan storage:link --force

# 2. Полностью сбрасываем БД, пересоздаем таблицы и накатываем сиды заново
php artisan migrate:fresh --force --seed

# 3. Запускаем обработчик очередей в фоновом режиме (&)
php artisan queue:work --tries=3 --timeout=300 &

# 4. Запускаем основной веб-сервер (он остается в фокусе, чтобы контейнер не выключился)
php artisan serve --host=0.0.0.0 --port=10000
