#!/usr/bin/env bash
# Runs the Flutter integration tests (customer and driver apps) against a live, throwaway API (Phase 14).
#
#   mobile/integration_test.sh [device]      device: a `flutter devices` id (default: the first one found;
#                                             on an Android emulator the API is reached at 10.0.2.2)
#
# Starts the API on a fresh *_e2e database (E2E_DB_DATABASE, default tolbazar_mobile_e2e) filled by
# MobileE2ESeeder (TEST DATA), keeps the outbox and the delivery dispatcher running as the scheduler would,
# passes the API address and the seeded tokens to the tests with --dart-define, and stops everything after.
# Needs the backend .env (or the same variables exported) and Flutter on PATH.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
DEVICE="${1:-}"
PORT="${E2E_API_PORT:-8004}"
WORK="$(mktemp -d)"

cd "$ROOT/backend"
export DB_DATABASE="${E2E_DB_DATABASE:-tolbazar_mobile_e2e}"
case "$DB_DATABASE" in *_e2e) ;; *) echo "refusing: the database name must end in _e2e (got $DB_DATABASE)" >&2; exit 1 ;; esac
export APP_ENV=local APP_URL="http://127.0.0.1:$PORT" QUEUE_CONNECTION=sync SMS_DRIVER=log
export SEARCH_INDEX_PREFIX=tolbazar_mobile_e2e_ CACHE_PREFIX=tolbazar_mobile_e2e_ REDIS_PREFIX=tolbazar_mobile_e2e_
export E2E_OUT="$WORK/data.json"

pids=()
cleanup() {
  for p in "${pids[@]}"; do kill "$p" 2>/dev/null || true; done
  rm -f "$E2E_OUT"   # live bearer tokens for the throwaway database
  rm -rf "$WORK"
}
trap cleanup EXIT
trap 'echo "failed: $BASH_COMMAND" >&2' ERR

php artisan cache:clear --quiet
php artisan migrate:fresh --force --quiet
php artisan db:seed --class=MobileE2ESeeder --force
php artisan outbox:dispatch --quiet
php artisan search:reindex --quiet
php artisan storage:link --quiet 2>/dev/null || true

# Several workers: the apps poll while the tests call the API themselves.
(cd public && PHP_CLI_SERVER_WORKERS=4 exec php -S "127.0.0.1:$PORT" ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php > "$WORK/api.log" 2>&1) &
pids+=($!)
# What the scheduler does in production (bootstrap/app.php), faster: jobs appear and are offered within seconds.
(while true; do php artisan outbox:dispatch --quiet; php artisan delivery:dispatch --quiet; sleep 2; done) > "$WORK/dispatch.log" 2>&1 &
pids+=($!)
for _ in $(seq 1 60); do curl -sf -o /dev/null "http://127.0.0.1:$PORT/api/v1/categories" && break; sleep 1; done

host=127.0.0.1
if [ -z "$DEVICE" ]; then DEVICE=$(flutter devices --machine 2>/dev/null | python3 -c 'import json,sys; d=json.load(sys.stdin); print(d[0]["id"] if d else "")'); fi
case "$DEVICE" in emulator-*) host=10.0.2.2 ;; esac
read_json() { python3 -c 'import json,sys; d=json.load(open(sys.argv[1])); print(eval(sys.argv[2], {}, {"d": d}))' "$E2E_OUT" "$1"; }
defines=(
  --dart-define=API_URL="http://$host:$PORT/api/v1"
  --dart-define=E2E_CUSTOMER_TOKEN="$(read_json 'd["customer"]["token"]')"
  --dart-define=E2E_CUSTOMER_PHONE="$(read_json 'd["customer"]["phone"]')"
  --dart-define=E2E_ADDRESS="$(read_json 'd["customer"]["address"]')"
  --dart-define=E2E_DRIVER_TOKEN="$(read_json 'd["driver"]["token"]')"
  --dart-define=E2E_DRIVER_PHONE="$(read_json 'd["driver"]["phone"]')"
  --dart-define=E2E_VENDOR_TOKEN="$(read_json 'd["vendor"]["token"]')"
  --dart-define=E2E_BUSINESS="$(read_json 'd["vendor"]["business"]')"
  --dart-define=E2E_STORE="$(read_json 'd["store"]')"
  --dart-define=E2E_OFFER="$(read_json 'd["offer"]')"
)

status=0
for app in customer driver; do
  echo "== $app app (device $DEVICE, API http://$host:$PORT)"
  (cd "$ROOT/mobile/apps/$app" && flutter test integration_test/live_api_test.dart ${DEVICE:+-d "$DEVICE"} "${defines[@]}") || status=1
done
[ "$status" -eq 0 ] || { echo "--- API requests (tail)"; grep -vE " (Accepted|Closing)$|Failed to poll event" "$WORK/api.log" | tail -60; echo "--- dispatch log (tail)"; tail -20 "$WORK/dispatch.log"; }
exit "$status"
