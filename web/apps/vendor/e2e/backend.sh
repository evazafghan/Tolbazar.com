#!/usr/bin/env bash
# Starts a throwaway API for the vendor site's end-to-end tests: a fresh *_e2e database with the demo catalogue and
# the DEMO vendor accounts (DemoVendorSeeder: public password, dev/test only), on its own port. SMS codes go to the
# development SMS log (backend/storage/logs/sms-*.log), where the tests read them.
# Usage: web/apps/vendor/e2e/backend.sh        (serves on :8003 until killed)
set -euo pipefail
cd "$(dirname "$0")/../../../../backend"

export DB_DATABASE="${E2E_DB_DATABASE:-tolbazar_vendor_e2e}"
case "$DB_DATABASE" in
  *_e2e) ;;
  *) echo "refusing: E2E database name must end in _e2e (got $DB_DATABASE)" >&2; exit 1 ;;
esac
PORT="${E2E_API_PORT:-8003}"
export APP_ENV=local APP_URL="http://localhost:${PORT}"
export SEARCH_INDEX_PREFIX=tolbazar_e2e_vendor_ CACHE_PREFIX=tolbazar_e2e_vendor_ REDIS_PREFIX=tolbazar_e2e_vendor_
# SMS jobs run inline so the dev log driver writes codes immediately (sign-in tests read them).
export QUEUE_CONNECTION=sync SMS_DRIVER=log
# The vendor site never searches the catalogue: PostgreSQL full-text search (a production driver) avoids Meilisearch.
export SEARCH_DRIVER="${E2E_SEARCH_DRIVER:-database}"

php artisan cache:clear --quiet   # rate-limit counters from earlier runs
php artisan migrate:fresh --force --quiet
php artisan db:seed --class=DemoCatalogSeeder --force --quiet
php artisan db:seed --class=DemoVendorSeeder --force --quiet
php artisan outbox:dispatch --quiet
echo "Vendor E2E API ready on http://127.0.0.1:${PORT}/api/v1 (database ${DB_DATABASE})"
exec php artisan serve --host=127.0.0.1 --port="$PORT" --no-reload
