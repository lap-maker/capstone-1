#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

if [ ! -f .env ]; then
    cp .env.example .env
fi

if ! grep -q "^APP_KEY=base64:" .env || grep -q "^APP_KEY=$" .env; then
    php artisan key:generate --force
fi

echo "Waiting for database connection..."
until php artisan migrate --force --no-interaction; do
    echo "Migration failed - retrying in 5 seconds..."
    sleep 5
done

php artisan db:seed --force
php artisan config:clear
php artisan cache:clear

chown -R www-data:www-data storage bootstrap/cache

exec "$@"
