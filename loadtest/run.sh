#!/usr/bin/env bash
# Measures how much search, checkout and bidding traffic the API handles on THIS machine (Phase 14).
#
#   loadtest/run.sh [output-dir]          (default loadtest/results; needs k6 on PATH)
#
# Starts a throwaway API on a fresh *_load database (LOADTEST_DB, default tolbazar_load) filled by
# LoadTestSeeder, then runs each flow at rising arrival rates (30 s per step) and writes report.md.
# The numbers describe the machine it ran on (a CI runner, a laptop), not the production VPS: the
# production containers (php-fpm, nginx) arrive in Phase 15, and the same scripts are meant to be
# pointed at staging then. Needs the backend .env (or the same variables exported) for PostgreSQL,
# Redis and, with SEARCH_DRIVER=meilisearch, Meilisearch.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
OUT="$(mkdir -p "${1:-$ROOT/loadtest/results}" && cd "${1:-$ROOT/loadtest/results}" && pwd)"
PORT="${LOADTEST_PORT:-8003}"
WORKERS="${LOADTEST_WORKERS:-$(nproc)}"
STEP="${LOADTEST_STEP:-30s}"
# Arrival rates (flows per second) per step; a flow stops climbing after its first clearly failed step.
SEARCH_RATES="${LOADTEST_SEARCH_RATES:-10 25 50 75 100 150}"
CHECKOUT_RATES="${LOADTEST_CHECKOUT_RATES:-2 5 10 15 20 30 40}"
BID_RATES="${LOADTEST_BID_RATES:-5 10 20 30 40 60 80}"
command -v k6 >/dev/null || { echo "k6 is not installed (https://grafana.com/docs/k6/latest/set-up/install-k6/)" >&2; exit 1; }

cd "$ROOT/backend"
export DB_DATABASE="${LOADTEST_DB:-tolbazar_load}"
case "$DB_DATABASE" in *_load) ;; *) echo "refusing: the load-test database name must end in _load (got $DB_DATABASE)" >&2; exit 1 ;; esac
export APP_ENV=loadtest APP_DEBUG=false LOG_LEVEL=warning APP_URL="http://127.0.0.1:$PORT"
export TRUSTED_PROXIES=127.0.0.1 SMS_DRIVER=log QUEUE_CONNECTION=redis
export CACHE_PREFIX=tolbazar_load_ REDIS_PREFIX=tolbazar_load_ SEARCH_INDEX_PREFIX=tolbazar_load_
export LOADTEST_OUT="$OUT/data.json"
# Cached config, routes and events go to this run's own folder: only processes started here read them,
# so tests or a dev server on the same checkout never pick up the load-test database by accident.
mkdir -p "$OUT/cache"
export APP_CONFIG_CACHE="$OUT/cache/config.php" APP_ROUTES_CACHE="$OUT/cache/routes.php" APP_EVENTS_CACHE="$OUT/cache/events.php"

pids=()
cleanup() {
  for p in "${pids[@]}"; do kill "$p" 2>/dev/null || true; done
  rm -f "$LOADTEST_OUT"   # live bearer tokens for the throwaway database
  rm -rf "$OUT/cache"
}
trap cleanup EXIT

php artisan migrate:fresh --force --quiet
php artisan db:seed --class=LoadTestSeeder --force
php artisan outbox:dispatch --quiet
php artisan search:reindex --quiet
php artisan config:cache --quiet && php artisan route:cache --quiet && php artisan event:cache --quiet

# PHP's built-in server with one process per core and OPcache on: the API code and database are the
# real thing; the web server is not the production one (see above).
# (Laravel's router script serves from the current directory, so start it inside public/.)
(cd public && PHP_CLI_SERVER_WORKERS="$WORKERS" exec php -d opcache.enable_cli=1 -d opcache.validate_timestamps=0 -d memory_limit=256M \
  -S "127.0.0.1:$PORT" ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php > "$OUT/server.log" 2>&1) &
pids+=($!)
php artisan queue:work --quiet --sleep=1 > "$OUT/queue.log" 2>&1 &
pids+=($!)
for _ in $(seq 1 60); do curl -sf -o /dev/null "http://127.0.0.1:$PORT/api/v1/categories" && break; sleep 1; done
curl -sf -o /dev/null "http://127.0.0.1:$PORT/api/v1/products" || { echo "the API did not start" >&2; cat "$OUT/server.log" >&2; exit 1; }

{
  echo "commit=$(git -C "$ROOT" rev-parse --short HEAD 2>/dev/null || echo unknown)"
  echo "date=$(date -u +%Y-%m-%dT%H:%MZ)"
  echo "cpu=$(grep -m1 'model name' /proc/cpuinfo | cut -d: -f2 | xargs) × $(nproc)"
  echo "memory=$(free -g | awk '/Mem:/ {print $2}') GB"
  echo "php=$(php -r 'echo PHP_VERSION;') built-in server, $WORKERS workers, OPcache"
  echo "postgres=$(php artisan tinker --execute 'echo DB::selectOne("show server_version")->server_version;' 2>/dev/null | tail -1)"
  echo "search=${SEARCH_DRIVER:-$(grep -m1 '^SEARCH_DRIVER=' .env 2>/dev/null | cut -d= -f2)}"
  echo "users=$(python3 -c 'import json,sys; d=json.load(open(sys.argv[1])); print(len(d["users"]), "customers,", len(d["offers"]), "offers,", len(d["auctions"]), "live auctions")' "$LOADTEST_OUT")"
  echo "step=$STEP"
} > "$OUT/environment.txt"

ladder() { # flow, rates…
  local flow=$1; shift
  for rate in "$@"; do
    k6 run --quiet --no-usage-report -e DEBUG="${LOADTEST_DEBUG:-}" -e FLOW="$flow" -e RATE="$rate" -e DURATION="$STEP" -e DATA="$LOADTEST_OUT" \
      -e BASE_URL="http://127.0.0.1:$PORT" -e SUMMARY="$OUT/$flow-$rate.json" "$ROOT/loadtest/tolbazar.js" || true
    if python3 "$ROOT/loadtest/report.py" --overloaded "$OUT/$flow-$rate.json"; then echo "$flow: stopping after $rate/s"; break; fi
  done
  return 0
}
ladder search $SEARCH_RATES
ladder checkout $CHECKOUT_RATES
ladder bid $BID_RATES

python3 "$ROOT/loadtest/report.py" "$OUT" > "$OUT/report.md"
echo "Report: $OUT/report.md"
