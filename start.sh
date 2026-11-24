#!/bin/sh

# 1. Очищаем кэш конфигурации
php artisan config:clear

php artisan storage:link --force

# 2. Создаем файл базы данных SQLite, если его нет
touch /var/www/database/database.sqlite

# 3. Безопасно накатываем миграции без разрушения существующих данных
php artisan migrate --force

# Накатываем сиды только если БД пуста (нет пользователей) или явно задан SEED_ON_START=true
USER_COUNT=$(php -r "require 'vendor/autoload.php'; \$app = require 'bootstrap/app.php'; \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo App\Models\User::count();")
if [ "$USER_COUNT" = "0" ] || [ "$SEED_ON_START" = "true" ]; then
    php artisan db:seed --force
fi

# 4. Запускаем обработчик очередей в фоновом режиме (&)
php artisan queue:work --tries=3 --timeout=300 &

# 5. Запускаем основной веб-сервер
php artisan serve --host=0.0.0.0 --port=10000
