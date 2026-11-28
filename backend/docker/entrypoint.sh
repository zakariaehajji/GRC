#!/bin/sh
set -e

php artisan config:clear || true

# Bind PORT immediately so Render's free-tier port scan does not kill the deploy
# while migrations / seeders are still running.
php artisan serve --host=0.0.0.0 --port="${PORT:-10000}" &
SERVER_PID=$!

# Wait until the port is accepting connections (max ~30s)
i=0
while [ "$i" -lt 30 ]; do
  if php -r "exit(@fsockopen('127.0.0.1', getenv('PORT') ?: 10000) ? 0 : 1);" 2>/dev/null; then
    break
  fi
  i=$((i + 1))
  sleep 1
done

php artisan migrate --force
php artisan db:seed --force
php artisan config:cache || true
php artisan route:cache || true

wait "$SERVER_PID"
