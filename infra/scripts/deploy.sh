#!/usr/bin/env bash
# Deploy one image tag (a git commit SHA built by .github/workflows/images.yml) to one environment.
#
#   infra/scripts/deploy.sh staging 3c76796…        # always staging first
#   infra/scripts/deploy.sh prod    3c76796…
#   infra/scripts/deploy.sh prod    --rollback      # back to the tag that ran before the last deploy
#
# Steps, stopping at the first failure:
#   1. encrypted off-site database backup (BACKUP_ENV, default /etc/tolbazar/backup-<env>.env);
#      dev skips it unless BACKUP_ENV is set. On a local trial server (staging or dev, never prod)
#      LOCAL_BACKUP_DIR=<dir> takes a plain pg_dump into that directory instead (infra/scripts/local-server.sh)
#   2. pull the new images
#   3. migrations + partition upkeep as tolbazar_owner (one-off container; the app role cannot DDL)
#   4. start the new containers and wait for their health checks
#   5. smoke checks: /api/v1/health through the API's nginx, each web app answers
#   6. record the tag in the env file (TAG=) and in /etc/tolbazar/<env>.deploys
# If 4 or 5 fail, the previous tag is started again. Migrations are NOT reversed: every migration
# must keep the previous release working (add columns/tables first, drop in a later release).
# If a migration itself fails, Postgres rolled that migration back and the old containers keep running.
set -euo pipefail
ENV_NAME="${1:?usage: deploy.sh <prod|staging|dev> <tag|--rollback>}"
ARG="${2:?usage: deploy.sh <prod|staging|dev> <tag|--rollback>}"
case "$ENV_NAME" in prod|staging|dev) ;; *) echo "unknown env: $ENV_NAME" >&2; exit 2 ;; esac
HERE="$(cd "$(dirname "$0")" && pwd)"
STACK="$HERE/stack.sh"
ENV_FILE="${ENV_FILE:-/etc/tolbazar/$ENV_NAME.env}"
export ENV_FILE
[[ -w "$ENV_FILE" ]] || { echo "env file not writable: $ENV_FILE" >&2; exit 1; }
DEPLOY_LOG="${DEPLOY_LOG:-$(dirname "$ENV_FILE")/$ENV_NAME.deploys}"
[[ "$ENV_NAME" == dev ]] && export PROFILES="app ${PROFILES:-}"

log() { printf '%s deploy[%s] %s\n' "$(date -u +%FT%TZ)" "$ENV_NAME" "$*"; }
env_value() { sed -n "s/^$1=\\([^ #]*\\).*/\\1/p" "$ENV_FILE" | tail -n 1; }

PREVIOUS="$(env_value TAG)"
if [[ "$ARG" == --rollback ]]; then
  [[ -r "$DEPLOY_LOG" ]] || { echo "no deploy history in $DEPLOY_LOG" >&2; exit 1; }
  NEW="$(awk '$2=="deployed"{prev=last; last=$3} END{print prev}' "$DEPLOY_LOG")"
  [[ -n "$NEW" ]] || { echo "no earlier tag recorded in $DEPLOY_LOG" >&2; exit 1; }
  log "rolling back from $PREVIOUS to $NEW"
else
  NEW="$ARG"
fi
[[ "$NEW" =~ ^[0-9a-f]{7,64}$|^[A-Za-z0-9._-]+-local$ ]] || { echo "tag must be a commit SHA: $NEW" >&2; exit 2; }
# The shell's TAG wins over the env file's; the env file changes only after a successful deploy.
export TAG="$NEW"

# 1. Backup (the database must be up for it; data services are started without touching the app).
"$STACK" "$ENV_NAME" up -d --wait postgres redis
BACKUP_ENV="${BACKUP_ENV:-}"
LOCAL_BACKUP_DIR="${LOCAL_BACKUP_DIR:-}"
[[ -n "$LOCAL_BACKUP_DIR" && "$ENV_NAME" == prod ]] && { echo "LOCAL_BACKUP_DIR is not a backup for prod: set up BACKUP_ENV (BACKUP_RECOVERY.md)" >&2; exit 2; }
[[ -z "$BACKUP_ENV" && -z "$LOCAL_BACKUP_DIR" && "$ENV_NAME" != dev ]] && BACKUP_ENV="/etc/tolbazar/backup-$ENV_NAME.env"
if [[ -n "$LOCAL_BACKUP_DIR" ]]; then
  install -d -m 700 "$LOCAL_BACKUP_DIR"
  dump="$LOCAL_BACKUP_DIR/$(env_value PG_DATABASE)-$(date -u +%Y%m%dT%H%M%SZ).dump"
  log "local backup before deploy ($dump; this server only, not off-site)"
  ( umask 077; "$STACK" "$ENV_NAME" exec -T postgres sh -c 'pg_dump -Fc -U "$POSTGRES_USER" "$POSTGRES_DB"' > "$dump" )
  [[ -s "$dump" ]] || { echo "local backup is empty: $dump" >&2; exit 1; }
  ls -1t "$LOCAL_BACKUP_DIR"/*.dump | tail -n +"$(( ${LOCAL_BACKUP_KEEP:-5} + 1 ))" | xargs -r rm -f --
elif [[ -n "$BACKUP_ENV" ]]; then
  log "backup before deploy ($BACKUP_ENV)"
  BACKUP_ENV="$BACKUP_ENV" "$HERE/../backup/pg-backup.sh"
else
  log "dev: no backup"
fi

# 2. Pull.
if [[ "${SKIP_PULL:-0}" != 1 ]]; then
  log "pulling $NEW"
  "$STACK" "$ENV_NAME" pull --quiet php api-http web-customer web-vendor web-admin
fi

# 3. Migrations as the owner role, in a one-off container of the NEW image.
DB_PASSWORD="$(env_value PG_OWNER_PASSWORD)"
export DB_PASSWORD
owner() { "$STACK" "$ENV_NAME" run --rm --no-deps -T -e DB_USERNAME=tolbazar_owner -e DB_PASSWORD php php artisan "$@"; }
log "migrations"
owner migrate --force --no-interaction
owner audit:partitions --no-interaction
owner delivery:ensure-partitions --no-interaction
unset DB_PASSWORD

start_tag() { TAG="$1" "$STACK" "$ENV_NAME" up -d --wait --wait-timeout 180; }

smoke() {
  local body
  body="$("$STACK" "$ENV_NAME" exec -T api-http wget -qO- http://127.0.0.1:8000/api/v1/health)" || return 1
  grep -q '"status":"ok"' <<<"$body" || { echo "health: $body" >&2; return 1; }
  for app in web-customer web-vendor web-admin; do
    "$STACK" "$ENV_NAME" exec -T "$app" node -e \
      'fetch("http://127.0.0.1:3000/robots.txt").then(r=>process.exit(r.ok?0:1),()=>process.exit(1))' \
      || { echo "$app does not answer" >&2; return 1; }
  done
  # Server-side rendering reaches the API through the app network alias.
  "$STACK" "$ENV_NAME" exec -T web-customer node -e \
    'fetch(process.env.API_URL+"/health").then(r=>process.exit(r.ok?0:1),()=>process.exit(1))' \
    || { echo "web-customer cannot reach the API" >&2; return 1; }
}

log "starting $NEW"
if start_tag "$NEW" && smoke; then
  "$STACK" "$ENV_NAME" exec -T php php artisan permission:cache-reset --no-interaction >/dev/null
  sed -i "s/^TAG=.*/TAG=$NEW/" "$ENV_FILE"
  grep -q '^TAG=' "$ENV_FILE" || echo "TAG=$NEW" >> "$ENV_FILE"
  printf '%s deployed %s\n' "$(date -u +%FT%TZ)" "$NEW" >> "$DEPLOY_LOG"
  log "OK: $NEW is live"
  exit 0
fi

log "FAILED: $NEW did not become healthy"
"$STACK" "$ENV_NAME" logs --tail 60 php api-http queue web-customer >&2 || true
if [[ -n "$PREVIOUS" && "$PREVIOUS" != "$NEW" && ! "$PREVIOUS" =~ CHANGE_ME ]]; then
  log "restarting previous tag $PREVIOUS"
  if start_tag "$PREVIOUS" && smoke; then
    printf '%s failed %s (kept %s)\n' "$(date -u +%FT%TZ)" "$NEW" "$PREVIOUS" >> "$DEPLOY_LOG"
    log "previous tag $PREVIOUS is running again"
  else
    log "PREVIOUS TAG ALSO UNHEALTHY — see BACKUP_RECOVERY.md and NAMECHEAP_DEPLOYMENT.md"
  fi
fi
exit 1
