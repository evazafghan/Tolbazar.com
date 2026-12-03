#!/usr/bin/env bash
# Starts a throwaway API for web end-to-end tests: a fresh *_e2e database seeded with the
# demo catalogue (DemoCatalogSeeder), its own search index, cache prefix and port.
# Usage: web/apps/customer/e2e/backend.sh        (serves on :8001 until killed)
# Needs the backend .env (DB/Redis/Meilisearch credentials) or the same variables exported.
set -euo pipefail
cd "$(dirname "$0")/../../../../backend"

export DB_DATABASE="${E2E_DB_DATABASE:-tolbazar_e2e}"
case "$DB_DATABASE" in
  *_e2e) ;;
  *) echo "refusing: E2E database name must end in _e2e (got $DB_DATABASE)" >&2; exit 1 ;;
esac
PORT="${E2E_API_PORT:-8001}"
export APP_ENV=local APP_URL="http://localhost:${PORT}"
# Product photos on the website's origin, as in production (NAMECHEAP_DEPLOYMENT.md); the
# test web server proxies /storage/media back here (MEDIA_PROXY_TARGET, dev/test only).
export MEDIA_URL="${E2E_MEDIA_URL:-http://localhost:${E2E_WEB_PORT:-3100}/storage/media}"
export SEARCH_INDEX_PREFIX=tolbazar_e2e_ CACHE_PREFIX=tolbazar_e2e_ REDIS_PREFIX=tolbazar_e2e_
# SMS jobs run inline so the dev log driver writes codes immediately (sign-in tests read them).
export QUEUE_CONNECTION=sync SMS_DRIVER=log

php artisan cache:clear --quiet   # rate-limit counters from earlier runs (cache store only)
php artisan migrate:fresh --force --quiet
php artisan db:seed --class=DemoCatalogSeeder --force --quiet
php artisan outbox:dispatch --quiet
php artisan search:reindex --quiet
php artisan storage:link --quiet 2>/dev/null || true
echo "E2E API ready on http://127.0.0.1:${PORT}/api/v1 (database ${DB_DATABASE})"
exec php artisan serve --host=127.0.0.1 --port="$PORT" --no-reload
