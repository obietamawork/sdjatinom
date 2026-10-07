#!/usr/bin/env bash
set -euo pipefail

# Ensure Laravel runtime directories exist and are writable
mkdir -p \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/storage/app/private/downloads \
    /var/www/html/storage/app/public/media \
    /var/www/html/bootstrap/cache

chown -R www-data:www-data \
    /var/www/html/storage/framework \
    /var/www/html/storage/logs \
    /var/www/html/storage/app \
    /var/www/html/bootstrap/cache

chmod -R ug+rwX \
    /var/www/html/storage/framework \
    /var/www/html/storage/logs \
    /var/www/html/storage/app \
    /var/www/html/bootstrap/cache

exec docker-php-entrypoint "$@"