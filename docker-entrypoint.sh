#!/bin/sh
set -e
cd /var/www/html

# Hosting bergan PORT da tinglash (Render/Koyeb)
PORT="${PORT:-8080}"
sed -ri "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs
chown -R www-data:www-data storage bootstrap/cache
php artisan storage:link --force || true
php artisan migrate --seed --force
php artisan config:cache
php artisan view:cache

exec apache2-foreground
