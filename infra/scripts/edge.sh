#!/usr/bin/env bash
# Manage the edge Nginx proxy.
#
#   infra/scripts/edge.sh up        # ensure networks + placeholder certs, start/recreate nginx
#   infra/scripts/edge.sh reload    # validate config and hot-reload (e.g. after cert renewal)
#   infra/scripts/edge.sh test      # validate config only
#   infra/scripts/edge.sh <compose args...>
#
# Env file: /etc/tolbazar/edge.env (override with ENV_FILE=...).
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/../compose/edge" && pwd)"
ENV_FILE="${ENV_FILE:-/etc/tolbazar/edge.env}"
[[ -r "$ENV_FILE" ]] || { echo "env file not readable: $ENV_FILE (copy edge.env.example)" >&2; exit 1; }
set -a
# shellcheck source=/dev/null
. "$ENV_FILE"
set +a
: "${PROD_DOMAIN:?}" "${STAGING_DOMAIN:?}" "${SELFSIGNED_DIR:?}"
compose() { docker compose -p tolbazar-edge --env-file "$ENV_FILE" -f "$ROOT/compose.yml" "$@"; }

# The app networks get the fixed APP_SUBNET from each stack's env file (Laravel trusts
# X-Forwarded-For only from it), so it does not matter whether the edge or the stack starts first.
ensure_networks() {
  local env n subnet
  for env in prod staging; do
    n="tolbazar-${env}_app"
    docker network inspect "$n" >/dev/null 2>&1 && continue
    subnet=""
    [[ -r "/etc/tolbazar/$env.env" ]] && subnet="$(sed -n 's/^APP_SUBNET=\([^ #]*\).*/\1/p' "/etc/tolbazar/$env.env" | tail -n 1)"
    if [[ -n "$subnet" ]]; then docker network create --subnet "$subnet" "$n" >/dev/null
    else docker network create "$n" >/dev/null; fi
  done
}

# Self-signed placeholder so Nginx can start before Let's Encrypt issuance.
ensure_selfsigned() {
  install -d -m 755 "$SELFSIGNED_DIR"
  local group domain
  for group in prod staging; do
    [[ $group == prod ]] && domain="$PROD_DOMAIN" || domain="$STAGING_DOMAIN"
    if [[ ! -s "$SELFSIGNED_DIR/$group.crt" ]]; then
      openssl req -x509 -newkey rsa:2048 -nodes -days 30 -sha256 \
        -keyout "$SELFSIGNED_DIR/$group.key" -out "$SELFSIGNED_DIR/$group.crt" \
        -subj "/CN=$domain" \
        -addext "subjectAltName=DNS:$domain,DNS:www.$domain,DNS:api.$domain,DNS:vendor.$domain,DNS:admin.$domain" \
        >/dev/null 2>&1
      chmod 644 "$SELFSIGNED_DIR/$group.crt"
      chmod 640 "$SELFSIGNED_DIR/$group.key"
      chgrp 101 "$SELFSIGNED_DIR/$group.key" 2>/dev/null || chmod 644 "$SELFSIGNED_DIR/$group.key"   # nginx gid in image
      echo "created self-signed placeholder for $group ($domain)"
    fi
  done
}

case "${1:-}" in
  up)     ensure_networks; ensure_selfsigned; compose up -d --force-recreate nginx ;;
  reload) compose exec -T nginx nginx -t && compose exec -T nginx nginx -s reload ;;
  test)   compose exec -T nginx nginx -t ;;
  "")     echo "usage: edge.sh up|reload|test|<compose args>" >&2; exit 2 ;;
  *)      compose "$@" ;;
esac
