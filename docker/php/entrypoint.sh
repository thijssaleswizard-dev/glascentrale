#!/usr/bin/env bash
set -e

cd /var/www/html

# Ensure .env exists
if [ ! -f .env ] && [ -f .env.example ]; then
    cp .env.example .env
fi

# Ensure vendor dependencies exist (useful on fresh clones)
if [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist
fi

# Ensure writable directories exist
mkdir -p storage/framework/{sessions,views,cache} storage/logs storage/app/public bootstrap/cache database
chown -R www-data:www-data storage bootstrap/cache database 2>/dev/null || true

# Ensure SQLite DB exists and is migrated + seeded if empty
if [ ! -f database/database.sqlite ]; then
    touch database/database.sqlite
    chown www-data:www-data database/database.sqlite 2>/dev/null || true
    php artisan migrate --seed --force
else
    TABLE_COUNT=$(sqlite3 database/database.sqlite "SELECT count(*) FROM sqlite_master WHERE type='table' AND name='projects';" 2>/dev/null || echo "0")
    if [ "$TABLE_COUNT" = "0" ]; then
        php artisan migrate --seed --force
    else
        php artisan migrate --force
    fi
fi

# Ensure storage symlink exists
if [ ! -L public/storage ]; then
    php artisan storage:link || true
fi

exec "$@"
