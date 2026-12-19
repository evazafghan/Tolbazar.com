#!/bin/sh
# API container entrypoint: checks the settings it cannot run without, caches config, routes and
# events from this container's environment, then runs the command (php-fpm, queue:work, schedule:work,
# or a one-off artisan command from the deploy script).
set -eu
cd /app

missing=""
for v in APP_KEY APP_URL DB_HOST DB_DATABASE DB_USERNAME DB_PASSWORD REDIS_HOST; do
  eval "val=\${$v:-}"
  [ -n "$val" ] || missing="$missing $v"
done
if [ -n "$missing" ]; then
  echo "tolbazar-entrypoint: missing required environment:$missing" >&2
  exit 64
fi
if [ "${APP_ENV:-}" = "production" ] && [ "${APP_DEBUG:-false}" != "false" ]; then
  echo "tolbazar-entrypoint: APP_DEBUG must be false in production" >&2
  exit 64
fi

# New volumes start with these from the image; older ones may lack a directory.
mkdir -p storage/app/public/media storage/app/private/documents

php artisan config:cache --no-interaction >/dev/null
php artisan route:cache --no-interaction >/dev/null
php artisan event:cache --no-interaction >/dev/null

exec "$@"
