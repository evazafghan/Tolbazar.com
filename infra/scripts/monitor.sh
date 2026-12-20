#!/usr/bin/env bash
# Health checks for one environment, every 5 minutes from tolbazar-monitor@<env>.timer.
#
#   sudo infra/scripts/monitor.sh prod          # prints each check; exit 1 if any problem
#
# Reports to MONITOR_URL (from the env file; e.g. a healthchecks.io check with a 10-minute grace time):
# a ping when everything is fine, <url>/fail with the list of problems otherwise. Because the check
# expects a ping every 5 minutes, a dead server, a stopped Docker or a broken timer alerts too.
# No secrets are sent: only check names, counts and percentages.
#
# Thresholds (env file, optional): MONITOR_DISK_MAX_PCT=85 MONITOR_MEM_MIN_MB=300 MONITOR_BACKUP_MAX_HOURS=8
# MONITOR_QUEUE_MAX=200 MONITOR_FAILED_JOBS_MAX=0 MONITOR_OUTBOX_MAX_MINUTES=10 MONITOR_CERT_MIN_DAYS=14
set -uo pipefail
ENV_NAME="${1:?usage: monitor.sh <prod|staging|dev>}"
case "$ENV_NAME" in prod|staging|dev) ;; *) echo "unknown env: $ENV_NAME" >&2; exit 2 ;; esac
HERE="$(cd "$(dirname "$0")" && pwd)"
ENV_FILE="${ENV_FILE:-/etc/tolbazar/$ENV_NAME.env}"
export ENV_FILE
[[ -r "$ENV_FILE" ]] || { echo "env file not readable: $ENV_FILE" >&2; exit 1; }
[[ "$ENV_NAME" == dev ]] && export PROFILES="app ${PROFILES:-}"
env_value() { sed -n "s/^$1=\\([^ #]*\\).*/\\1/p" "$ENV_FILE" | tail -n 1; }
setting() { local v; v="$(env_value "$1")"; echo "${v:-$2}"; }

PROJECT="tolbazar-$ENV_NAME"
PG_DATABASE="$(setting PG_DATABASE tolbazar)"
MONITOR_URL="$(env_value MONITOR_URL)"
BACKUP_ENV="${BACKUP_ENV:-/etc/tolbazar/backup-$ENV_NAME.env}"

problems=()
ok()      { printf 'ok    %s\n' "$*"; }
problem() { printf 'FAIL  %s\n' "$*"; problems+=("$*"); }
psql_q()  { docker exec "$PROJECT-postgres-1" psql -U postgres -d "$PG_DATABASE" -XtAq -c "$1" 2>/dev/null; }

# 1. Disk and memory
max_disk="$(setting MONITOR_DISK_MAX_PCT 85)"
docker_root="$(docker info -f '{{.DockerRootDir}}' 2>/dev/null || echo /var/lib/docker)"
for path in / "$docker_root"; do
  [[ -d "$path" ]] || continue
  pct="$(df -P "$path" | awk 'NR==2 {gsub("%","",$5); print $5}')"
  if (( pct > max_disk )); then problem "disk $path ${pct}% used (max ${max_disk}%)"; else ok "disk $path ${pct}% used"; fi
done
min_mem="$(setting MONITOR_MEM_MIN_MB 300)"
avail_mb=$(( $(awk '/^MemAvailable:/ {print $2}' /proc/meminfo) / 1024 ))
if (( avail_mb < min_mem )); then problem "memory available ${avail_mb} MB (min ${min_mem} MB)"; else ok "memory available ${avail_mb} MB"; fi

# 2. Containers: running, healthy, not restarting
mapfile -t containers < <(docker ps -a --filter "label=com.docker.compose.project=$PROJECT" --format '{{.Names}}')
if (( ${#containers[@]} == 0 )); then problem "no containers for $PROJECT"; fi
for c in "${containers[@]}"; do
  read -r state health restarts < <(docker inspect -f '{{.State.Status}} {{if .State.Health}}{{.State.Health.Status}}{{else}}none{{end}} {{.RestartCount}}' "$c")
  if [[ "$state" != running ]]; then problem "container $c is $state"
  elif [[ "$health" != healthy && "$health" != none ]]; then problem "container $c is $health"
  elif (( restarts >= 3 )); then problem "container $c restarted $restarts times"
  else ok "container $c $state/$health"; fi
done

# 3. Application (only once deployed)
if docker inspect "$PROJECT-api-http-1" >/dev/null 2>&1; then
  body="$("$HERE/stack.sh" "$ENV_NAME" exec -T api-http wget -qO- -T 10 http://127.0.0.1:8000/api/v1/health 2>/dev/null)"
  if grep -q '"status":"ok"' <<<"$body"; then ok "api health"; else problem "api health: ${body:-no answer}"; fi

  failed_max="$(setting MONITOR_FAILED_JOBS_MAX 0)"
  failed="$(psql_q "SELECT count(*) FROM failed_jobs WHERE failed_at > now() - interval '1 hour'")"
  if [[ -z "$failed" ]]; then problem "failed jobs: cannot query"
  elif (( failed > failed_max )); then problem "failed queue jobs in the last hour: $failed"
  else ok "failed queue jobs in the last hour: $failed"; fi

  outbox_max="$(setting MONITOR_OUTBOX_MAX_MINUTES 10)"
  stale="$(psql_q "SELECT count(*) FROM outbox_events WHERE dispatched_at IS NULL AND failed_at IS NULL AND created_at < now() - interval '$outbox_max minutes'")"
  if [[ -z "$stale" ]]; then problem "outbox: cannot query"
  elif (( stale > 0 )); then problem "outbox: $stale events waiting over $outbox_max min (scheduler stuck?)"
  else ok "outbox: nothing waiting over $outbox_max min"; fi

  queue_max="$(setting MONITOR_QUEUE_MAX 200)"
  prefix="$(setting REDIS_PREFIX tolbazar-database-)"
  for q in sms default; do
    # shellcheck disable=SC2016  # $REDIS_PASSWORD is expanded inside the Redis container
    len="$(docker exec -e Q="${prefix}queues:$q" "$PROJECT-redis-1" sh -c 'redis-cli -a "$REDIS_PASSWORD" --no-auth-warning llen "$Q"' 2>/dev/null)"
    if [[ ! "$len" =~ ^[0-9]+$ ]]; then problem "queue $q: cannot query"
    elif (( len > queue_max )); then problem "queue $q has $len jobs waiting (max $queue_max)"
    else ok "queue $q: $len waiting"; fi
  done
fi

# 4. Last backup (newest manifest in the backup job's local directory)
if [[ -r "$BACKUP_ENV" ]]; then
  local_dir="$(sed -n 's/^LOCAL_DIR=\([^ #]*\).*/\1/p' "$BACKUP_ENV" | tail -n 1)"
  max_h="$(setting MONITOR_BACKUP_MAX_HOURS 8)"
  newest="$(find "$local_dir" -maxdepth 1 -name "${PROJECT}_*.manifest.json" -printf '%T@\n' 2>/dev/null | sort -n | tail -1)"
  if [[ -z "$newest" ]]; then problem "no backup found in $local_dir"
  else
    age_h=$(( ($(date +%s) - ${newest%.*}) / 3600 ))
    if (( age_h >= max_h )); then problem "last backup ${age_h} h ago (max ${max_h} h)"; else ok "last backup ${age_h} h ago"; fi
  fi
elif [[ "$ENV_NAME" != dev ]]; then
  problem "backup not configured ($BACKUP_ENV missing)"
fi

# 5. TLS certificate served by the edge for the API name
app_url="$(env_value APP_URL)"; host="${app_url#https://}"; host="${host%%/*}"
if [[ "$ENV_NAME" != dev && -n "$host" ]]; then
  min_days="$(setting MONITOR_CERT_MIN_DAYS 14)"
  cert="$(echo | timeout 10 openssl s_client -connect 127.0.0.1:443 -servername "$host" 2>/dev/null | openssl x509 2>/dev/null)"
  if [[ -z "$cert" ]]; then problem "tls $host: no certificate served"
  elif ! openssl x509 -checkend $(( min_days * 86400 )) -noout <<<"$cert" >/dev/null; then problem "tls $host: expires within $min_days days"
  elif [[ "$(openssl x509 -noout -issuer <<<"$cert" | cut -d= -f2-)" == "$(openssl x509 -noout -subject <<<"$cert" | cut -d= -f2-)" ]]; then
    problem "tls $host: self-signed placeholder certificate"
  else ok "tls $host valid for over $min_days days"; fi
fi

# Report
if (( ${#problems[@]} == 0 )); then
  [[ -n "$MONITOR_URL" ]] && curl -fsS -m 10 --retry 3 "$MONITOR_URL" >/dev/null 2>&1
  echo "all checks passed"
  exit 0
fi
if [[ -n "$MONITOR_URL" ]]; then
  for p in "${problems[@]}"; do printf '%s: %s\n' "$ENV_NAME" "$p"; done | head -c 9000 \
    | curl -fsS -m 10 --retry 3 --data-binary @- "$MONITOR_URL/fail" >/dev/null 2>&1
fi
echo "${#problems[@]} problem(s)"
exit 1
