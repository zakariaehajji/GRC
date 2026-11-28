#!/bin/sh
set -e

php artisan config:clear || true
php artisan migrate --force
php artisan db:seed --force
php artisan config:cache || true
php artisan route:cache || true

exec php artisan serve --host=0.0.0.0 --port="${PORT:-10000}"
