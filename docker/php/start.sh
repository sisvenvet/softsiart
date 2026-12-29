#!/bin/sh
# Prepares the project the first time it starts, then runs PHP.
set -e

[ -f vendor/autoload.php ] || composer install --no-interaction --no-progress
grep -q '^APP_KEY=.' .env || php artisan key:generate --no-interaction
php artisan migrate --force --no-interaction

exec php-fpm
