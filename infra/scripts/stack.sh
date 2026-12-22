#!/usr/bin/env bash
# Run docker compose for one TolBazar environment's data/app stack.
#
#   infra/scripts/stack.sh prod    up -d
#   infra/scripts/stack.sh staging ps
#   infra/scripts/stack.sh dev     up -d          # local machine; publishes ports on 127.0.0.1
#
# Env file: /etc/tolbazar/<env>.env (override with ENV_FILE=...). Enable search with PROFILES=search.
# The application containers (profile "app") are always on for prod and staging; dev opts in
# with PROFILES=app (images from IMAGE_REPO/TAG, e.g. built locally).
set -euo pipefail
ENV_NAME="${1:?usage: stack.sh <prod|staging|dev> <compose args...>}"; shift
case "$ENV_NAME" in prod|staging|dev) ;; *) echo "unknown env: $ENV_NAME" >&2; exit 2 ;; esac
ROOT="$(cd "$(dirname "$0")/../compose/stack" && pwd)"
ENV_FILE="${ENV_FILE:-/etc/tolbazar/$ENV_NAME.env}"
[[ -r "$ENV_FILE" ]] || { echo "env file not readable: $ENV_FILE (copy stack.env.example)" >&2; exit 1; }
PROJECT="tolbazar-$ENV_NAME"
grep -q "^STACK_NAME=$PROJECT\b" "$ENV_FILE" || { echo "STACK_NAME in $ENV_FILE must be $PROJECT" >&2; exit 1; }

# Shared networks must exist before either this stack or the edge proxy starts. The app network
# has a fixed subnet (APP_SUBNET) because Laravel trusts X-Forwarded-For only from that range.
env_value() { sed -n "s/^$1=\([^ #]*\).*/\1/p" "$ENV_FILE" | tail -n 1; }
APP_SUBNET="$(env_value APP_SUBNET)"
if ! docker network inspect "${PROJECT}_app" >/dev/null 2>&1; then
  if [[ -n "$APP_SUBNET" ]]; then
    docker network create --subnet "$APP_SUBNET" "${PROJECT}_app" >/dev/null
  else
    docker network create "${PROJECT}_app" >/dev/null
  fi
elif [[ -n "$APP_SUBNET" ]]; then
  actual="$(docker network inspect -f '{{range .IPAM.Config}}{{.Subnet}}{{end}}' "${PROJECT}_app")"
  [[ "$actual" == "$APP_SUBNET" ]] || {
    echo "${PROJECT}_app has subnet $actual but APP_SUBNET is $APP_SUBNET; fix the env file" >&2; exit 1; }
fi

files=(-f "$ROOT/compose.yml")
[[ "$ENV_NAME" == dev ]] && files+=(-f "$ROOT/compose.dev.yml")
profile_args=()
[[ "$ENV_NAME" != dev ]] && profile_args+=(--profile app)
for p in ${PROFILES:-}; do profile_args+=(--profile "$p"); done

exec docker compose -p "$PROJECT" --env-file "$ENV_FILE" "${files[@]}" "${profile_args[@]}" "$@"
