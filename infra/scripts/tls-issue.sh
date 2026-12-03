#!/usr/bin/env bash
# Issue or renew Let's Encrypt certificates via the HTTP-01 webroot challenge.
# Prerequisites: DNS A/AAAA records for every name point at this VPS, edge is up.
#
#   infra/scripts/tls-issue.sh issue prod             # first issuance (then nginx restarts to switch from placeholder)
#   infra/scripts/tls-issue.sh issue staging
#   infra/scripts/tls-issue.sh issue prod --dry-run   # test against LE staging CA, nothing saved
#   infra/scripts/tls-issue.sh renew                  # cron/systemd timer, twice daily
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
ENV_FILE="${ENV_FILE:-/etc/tolbazar/edge.env}"
set -a
# shellcheck source=/dev/null
. "$ENV_FILE"
set +a
: "${PROD_DOMAIN:?}" "${STAGING_DOMAIN:?}" "${LETSENCRYPT_EMAIL:?}"
[[ "$LETSENCRYPT_EMAIL" == *CHANGE_ME* ]] && { echo "set LETSENCRYPT_EMAIL in $ENV_FILE" >&2; exit 1; }
certbot() { "$HERE/edge.sh" --profile tls run --rm certbot "$@"; }

case "${1:-}" in
  issue)
    group="${2:?prod|staging}"; shift 2
    case "$group" in
      prod)    d="$PROD_DOMAIN";    names=(-d "$d" -d "www.$d" -d "api.$d" -d "vendor.$d" -d "admin.$d") ;;
      staging) d="$STAGING_DOMAIN"; names=(-d "$d" -d "api.$d" -d "vendor.$d" -d "admin.$d") ;;
      *) echo "unknown group: $group" >&2; exit 2 ;;
    esac
    certbot certonly --webroot -w /var/www/acme --cert-name "tolbazar-$group" "${names[@]}" \
      --email "$LETSENCRYPT_EMAIL" --agree-tos --no-eff-email --non-interactive --keep-until-expiring "$@"
    [[ " $* " == *" --dry-run "* ]] || "$HERE/edge.sh" up   # re-link certs from placeholder to Let's Encrypt
    ;;
  renew)
    certbot renew --webroot -w /var/www/acme --quiet
    "$HERE/edge.sh" reload
    ;;
  *) echo "usage: tls-issue.sh issue <prod|staging> [--dry-run] | renew" >&2; exit 2 ;;
esac
