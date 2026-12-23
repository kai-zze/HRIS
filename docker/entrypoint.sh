#!/usr/bin/env sh
set -eu

PORT="${PORT:-10000}"
sed -i "s/__PORT__/${PORT}/g" /etc/nginx/sites-available/default

mkdir -p \
    /var/www/html/storage/app/public \
    /var/www/html/storage/app/private \
    /var/www/html/storage/framework/cache \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache

if [ ! -L /var/www/html/public/storage ]; then
    php artisan storage:link --no-interaction || true
fi

php artisan migrate --force --no-interaction

USER_COUNT="$(php -r "require 'vendor/autoload.php'; \$app = require 'bootstrap/app.php'; \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo \App\Models\User::query()->count();" 2>/dev/null || echo "0")"
if [ "${USER_COUNT}" = "0" ]; then
    php artisan db:seed --force --no-interaction
fi

php artisan optimize --no-interaction
php artisan filament:optimize --no-interaction || true

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R ug+rwX,o+rX /var/www/html/storage /var/www/html/bootstrap/cache

php-fpm -D
exec nginx -g "daemon off;"
