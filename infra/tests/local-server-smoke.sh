#!/usr/bin/env bash
# Checks a local-server install (infra/scripts/local-server.sh) from a device's point of view, through the edge
# proxy on this machine. Read-only apart from one sign-in code request and, with CREATE_ADMIN=<phone>, one admin.
#
#   sudo infra/tests/local-server-smoke.sh
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
CONF="${TOLBAZAR_ETC:-/etc/tolbazar}"
D="$(sed -n 's/^STAGING_DOMAIN=//p' "$CONF/edge.env")"
KEY="$(sed -n 's/^STAGING_API_KEY=//p' "$CONF/edge.env")"
LOGIN="$(sed 's/.*: //; s| / |:|' "$CONF/local-server-login.txt")"
CA="$CONF/local-ca/local-ca.crt"
export NO_PROXY="*" no_proxy="*"
fails=0
check() { if "${@:2}"; then echo "ok   $1"; else echo "FAIL $1" >&2; fails=$((fails + 1)); fi; }
c() { local host="$1"; shift; curl -sS --max-time 20 --cacert "$CA" --resolve "$host:443:127.0.0.1" "$@"; }
code_of() { c "$1" -o /dev/null -w '%{http_code}' "${@:2}" "https://$1${PATH_:-/}"; }
is() { [[ "$1" == "$2" ]] || { echo "     got $1, expected $2" >&2; return 1; }; }

check "certificate for $D is trusted via the local CA" is "$(c "$D" -o /dev/null -w '%{ssl_verify_result}' -u "$LOGIN" "https://$D/en")" 0
for h in "$D" "vendor.$D" "admin.$D"; do
  check "$h asks for the website login" is "$(PATH_=/en code_of "$h")" 401
  check "$h opens with the login" is "$(PATH_=/en/signin code_of "$h" -u "$LOGIN")" 200
done
home_has_demo() { c "$D" -u "$LOGIN" "https://$D/en" | grep -q 'Herat Bazaar'; }
api_healthy() { c "api.$D" -H "X-Staging-Key: $KEY" "https://api.$D/api/v1/health" | grep -q '"status":"ok"'; }
check "the customer home page shows the demo stores" home_has_demo
# Prices are formatted by the API in the request's language; it needs Pashto and Dari locale data (icu-data-full).
for l in ps fa; do check "a store page with prices opens in $l" is "$(PATH_=/$l/s/pamir-grocery code_of "$D" -u "$LOGIN")" 200; done
check "the API refuses requests without the staging key" is "$(PATH_=/api/v1/health code_of "api.$D")" 403
check "the API is healthy" api_healthy
photo_open() { local c; c="$(c "$D" -o /dev/null -w '%{http_code}' "https://$D/storage/media/none.webp")"; [[ "$c" == 200 || "$c" == 404 ]] || { echo "     got $c, expected 200 or 404 (not 401)" >&2; return 1; }; }
check "product photos load without the website login (for the apps)" photo_open
check "plain HTTP redirects to HTTPS" is "$(curl -sS -o /dev/null -w '%{http_code}' --resolve "$D:80:127.0.0.1" "http://$D/en")" 301

phone="0700$(printf '%06d' $((RANDOM * 30 % 1000000)))"
check "a sign-in code can be requested" is "$(c "api.$D" -o /dev/null -w '%{http_code}' -H "X-Staging-Key: $KEY" -H 'content-type: application/json' \
  -H 'accept: application/json' -d "{\"phone\":\"$phone\",\"purpose\":\"login\"}" "https://api.$D/api/v1/auth/otp/request")" 202
got=""
for _ in $(seq 1 20); do got="$("$HERE/../scripts/local-server.sh" code "$phone" 2>/dev/null || true)"; [[ -n "$got" ]] && break; sleep 1; done
check "local-server.sh code reads it from the log" grep -qxE '[0-9]{6}' <<<"$got"

if [[ -n "${CREATE_ADMIN:-}" ]]; then
  check "local-server.sh admin creates an admin account" bash -c "'$HERE/../scripts/local-server.sh' admin '$CREATE_ADMIN' </dev/null | grep -q '^totp uri: otpauth://'"
fi
check "a database backup exists (taken before each deploy after the first)" bash -c "ls /var/backups/tolbazar/*.dump >/dev/null 2>&1 || [[ \$(grep -c deployed '$CONF/staging.deploys') -le 1 ]]"

echo
[[ $fails -eq 0 ]] && echo "local server smoke: all checks passed" || { echo "local server smoke: $fails failed" >&2; exit 1; }
