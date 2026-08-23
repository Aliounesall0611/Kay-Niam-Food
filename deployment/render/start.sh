#!/usr/bin/env sh
set -eu

cd /var/www/html
mkdir -p storage/app/public storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
php artisan storage:link --force
php artisan package:discover --ansi
php artisan optimize
php artisan app:security-check

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php artisan migrate --force
fi

if [ "${STAFF_BOOTSTRAP_ENABLED:-false}" = "true" ]; then
    php artisan db:seed --class=Database\\Seeders\\StaffSeeder --force
fi

exec /usr/bin/supervisord -c /etc/supervisor/conf.d/kaay-niam.conf
