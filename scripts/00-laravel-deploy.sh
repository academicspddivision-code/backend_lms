#!/usr/bin/env bash
# Only quick steps run before the web server starts: the host stops a container that does not
# answer its health check within 30 seconds. Migrations and caches follow in the background.
set -e
cd /var/www/html

if [ -z "$APP_KEY" ]; then
  echo "ERROR: APP_KEY is not set. Generate one with: php artisan key:generate --show" >&2
  exit 1
fi

echo "Preparing storage..."
# A fresh container (or a mounted disk) starts empty.
mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions \
         storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
# Uploads written to public/storage end up in storage/app/public (same link as artisan storage:link).
ln -sfn /var/www/html/storage/app/public public/storage || echo "Storage link skipped"

# Some hosts choose the port. nginx already listens on 3000.
if [[ "${PORT:-3000}" =~ ^[0-9]+$ ]] && [ "${PORT:-3000}" != "3000" ]; then
  sed -i "s/^  listen 3000;$/  listen 3000;\n  listen ${PORT};/" /etc/nginx/http.d/default.conf
fi

echo "Caching config..."
php artisan config:cache

after_start() {
  if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    for try in 1 2 3 4 5; do
      echo "Running migrations (try $try of 5)..."
      if php artisan migrate --force; then
        echo "Migrations finished."
        break
      fi
      if [ "$try" = 5 ]; then
        echo "ERROR: migrations failed 5 times. New pages will show errors until they succeed." >&2
      else
        sleep "${MIGRATE_RETRY_SECONDS:-10}"
      fi
    done
  fi

  echo "Caching views..."
  php artisan view:cache || echo "View cache skipped"
  chown -R www-data:www-data storage/framework bootstrap/cache
}

after_start &
echo "Starting the web server; migrations continue in the background."
