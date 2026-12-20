#!/usr/bin/env bash
# Post-deploy smoke tests: the deployed application through the edge, as a visitor reaches it
# (HTTPS → edge Nginx → websites / API). Run after every deploy, from the VPS or a laptop.
#
#   EDGE_IP=<vps ip> INSECURE=0 infra/tests/app-smoke.sh                       # production
#   ENVIRONMENT=staging STAGING_BASIC=user:pass STAGING_API_KEY=… infra/tests/app-smoke.sh
#
# Read-only: GET requests only, no sign-in, nothing written. INSECURE=1 (default) accepts the
# self-signed placeholder certificate; use INSECURE=0 once Let's Encrypt certificates are issued.
set -uo pipefail
export NO_PROXY="*" no_proxy="*"
IP="${EDGE_IP:-127.0.0.1}"
ENVIRONMENT="${ENVIRONMENT:-prod}"
case "$ENVIRONMENT" in
  prod)    D="${PROD_DOMAIN:-tolbazar.com}" ;;
  staging) D="${STAGING_DOMAIN:-staging.tolbazar.com}" ;;
  *) echo "ENVIRONMENT must be prod or staging" >&2; exit 2 ;;
esac
SITE="$D"; API="api.$D"; VENDOR="vendor.$D"; ADMIN="admin.$D"
K=(); [[ "${INSECURE:-1}" == 1 ]] && K=(-k)
WEB_AUTH=(); API_AUTH=()
if [[ "$ENVIRONMENT" == staging ]]; then
  [[ -n "${STAGING_BASIC:-}" ]] && WEB_AUTH=(-u "$STAGING_BASIC")
  [[ -n "${STAGING_API_KEY:-}" ]] && API_AUTH=(-H "X-Staging-Key: $STAGING_API_KEY")
fi
pass=0; fail=0
TMP="$(mktemp -d)"; trap 'rm -rf "$TMP"' EXIT

# get <host> <path> [curl args...] → headers in $TMP/h (lower-case names), body in $TMP/b
get() {
  local host="$1" path="$2"; shift 2
  curl -s "${K[@]}" --max-time 15 --resolve "$host:443:$IP" -D "$TMP/h.raw" -o "$TMP/b" "$@" "https://$host$path"
  tr -d '\r' < "$TMP/h.raw" | sed 's/^\([^:]*\):/\L\1:/' > "$TMP/h"
}
status() { awk 'NR==1 {print $2}' "$TMP/h"; }
header() { grep -i "^$1:" "$TMP/h" | head -1 | cut -d: -f2- | sed 's/^ //'; }
check() { if [[ "$2" == "$3" ]]; then echo "PASS  $1"; pass=$((pass+1)); else echo "FAIL  $1 (got '$2', want '$3')"; fail=$((fail+1)); fi; }
yes()   { if eval "$2"; then echo "PASS  $1"; pass=$((pass+1)); else echo "FAIL  $1"; fail=$((fail+1)); fi; }
no_duplicates() { # security headers must appear once (the edge adds them only when the app did not)
  local d; d="$(cut -d: -f1 "$TMP/h" | grep -E '^(strict-transport-security|x-content-type-options|referrer-policy|permissions-policy|x-frame-options|x-request-id|x-robots-tag|content-security-policy)$' | sort | uniq -d | tr '\n' ' ')"
  check "  … no duplicated security headers" "$d" ""
}
indexing() { # $1 = label; prod customer site indexable, everything else noindex
  if [[ "$ENVIRONMENT" == prod && "$1" == customer ]]; then check "  … indexable" "$(header x-robots-tag)" ""
  else check "  … noindex" "$(header x-robots-tag)" "noindex, nofollow"; fi
}

echo "=== $ENVIRONMENT ($D via $IP) ==="

echo "--- API ---"
get "$API" /api/v1/health "${API_AUTH[@]}"
check "health 200" "$(status)" 200
yes "  … status ok, database ok, redis ok" 'grep -q "\"status\":\"ok\"" "$TMP/b" && grep -q "\"database\":\"ok\"" "$TMP/b" && grep -q "\"redis\":\"ok\"" "$TMP/b"'
check "  … not cached" "$(header cache-control | grep -o no-store)" "no-store"
yes "  … HSTS" '[[ -n "$(header strict-transport-security)" ]]'
yes "  … one request id shared by the edge and the API (32 hex)" '[[ "$(header x-request-id)" =~ ^[0-9a-f]{32}$ ]]'
no_duplicates
get "$API" /api/v1/categories "${API_AUTH[@]}"
check "categories 200" "$(status)" 200
yes "  … JSON with data" 'grep -q "\"data\"" "$TMP/b"'
get "$API" /api/v1/no-such-route "${API_AUTH[@]}"
check "unknown route 404" "$(status)" 404
check "  … problem+json" "$(header content-type)" "application/problem+json"
yes "  … stable code NOT_FOUND" 'grep -q "\"code\":\"NOT_FOUND\"" "$TMP/b"'
yes "  … no framework details" '! grep -qiE "laravel|symfony|stack|exception|vendor/" "$TMP/b"'
get "$API" /.env "${API_AUTH[@]}"
check "/.env is not served" "$(status)" 404
get "$API" /index.php/../.env "${API_AUTH[@]}"
yes "  … nor via index.php" '[[ "$(status)" == 404 || "$(status)" == 400 ]]'

echo "--- Websites ---"
for pair in "customer:$SITE" "vendor:$VENDOR" "admin:$ADMIN"; do
  label="${pair%%:*}"; host="${pair#*:}"
  get "$host" / "${WEB_AUTH[@]}"
  check "$label / redirects to the default locale" "$(status) $(header location)" "307 /ps"
  page=/ps
  if [[ "$label" != customer ]]; then   # staff sites: signed-out visitors go to sign-in
    get "$host" /ps "${WEB_AUTH[@]}"
    check "$label /ps sends a signed-out visitor to sign-in" "$(status) $(header location)" "307 /ps/signin"
    page=/ps/signin
  fi
  get "$host" "$page" "${WEB_AUTH[@]}"
  check "$label $page 200" "$(status)" 200
  yes "  … Pashto, right to left" 'grep -q "lang=\"ps" "$TMP/b" && grep -q "dir=\"rtl\"" "$TMP/b"'
  yes "  … content security policy" '[[ "$(header content-security-policy)" == *"frame-ancestors '"'"'none'"'"'"* ]]'
  yes "  … no framework banner" '[[ -z "$(header x-powered-by)" ]]'
  indexing "$label"
  no_duplicates
done
get "$SITE" /fa "${WEB_AUTH[@]}"; check "customer /fa 200 (Dari)" "$(status)" 200
get "$SITE" /en "${WEB_AUTH[@]}"; check "customer /en 200" "$(status)" 200
yes "  … left to right" 'grep -q "dir=\"ltr\"" "$TMP/b"'

echo "--- Files on the site origin ---"
get "$SITE" /storage/media/smoke-test-missing.webp "${WEB_AUTH[@]}"
check "missing photo → 404 from the API's nginx (not 502/503)" "$(status)" 404
if [[ -n "${MEDIA_TEST_PATH:-}" ]]; then
  get "$SITE" "/storage/media/$MEDIA_TEST_PATH" "${WEB_AUTH[@]}"
  check "photo $MEDIA_TEST_PATH 200" "$(status)" 200
  check "  … cached for a year" "$(header cache-control)" "public, max-age=31536000, immutable"
fi
get "$SITE" /storage/private/documents/x.pdf "${WEB_AUTH[@]}"
yes "private documents are never served" '[[ "$(status)" == 404 ]]'

echo "--- HTTP ---"
r=$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' --max-time 10 --resolve "$API:80:$IP" "http://$API/api/v1/health")
check "http → https" "$r" "301 https://$API/api/v1/health"

echo "-------------------------------------------"
echo "RESULT: $pass passed, $fail failed"
[[ $fail -eq 0 ]]
