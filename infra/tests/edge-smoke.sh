#!/usr/bin/env bash
# Edge proxy smoke tests. Works locally and against the VPS.
#
#   EDGE_IP=127.0.0.1 STAGING_API_KEY=... STAGING_BASIC=user:pass infra/tests/edge-smoke.sh
#
# INSECURE=1 (default) accepts the self-signed placeholder; set INSECURE=0 once
# Let's Encrypt certificates are issued to also verify the certificate chain.
# WITH_FAKE_UPSTREAM=1 starts a throwaway container aliased prod-api on the prod
# app network to prove routing works when an upstream exists (local only).
set -uo pipefail
export NO_PROXY="*" no_proxy="*"   # always talk to EDGE_IP directly
IP="${EDGE_IP:-127.0.0.1}"; D="${PROD_DOMAIN:-tolbazar.com}"; S="${STAGING_DOMAIN:-staging.tolbazar.com}"
K=(); [[ "${INSECURE:-1}" == 1 ]] && K=(-k)
pass=0; fail=0
c() { # c <host> <path> [curl args...] → prints "status|content-type|headers-lowercased"
  local host="$1" path="$2"; shift 2
  curl -s "${K[@]}" -o /dev/null -D - --max-time 10 --resolve "$host:443:$IP" --resolve "$host:80:$IP" "$@" "https://$host$path" | tr -d '\r' | tr 'A-Z' 'a-z'
}
status() { head -1 <<<"$1" | awk '{print $2}'; }
check() { if [[ "$2" == "$3" ]]; then echo "PASS  $1"; pass=$((pass+1)); else echo "FAIL  $1 (got '$2', want '$3')"; fail=$((fail+1)); fi; }
has()   { if grep -q "$2" <<<"$3"; then echo "PASS  $1"; pass=$((pass+1)); else echo "FAIL  $1 (missing $2)"; fail=$((fail+1)); fi; }

echo "--- HTTP → HTTPS and ACME ---"
r=$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' --resolve "$D:80:$IP" "http://$D/some/page?x=1")
check "http redirects to https preserving path" "$r" "301 https://$D/some/page?x=1"
r=$(curl -s -o /dev/null -w '%{http_code}' --resolve "api.$D:80:$IP" "http://api.$D/.well-known/acme-challenge/none")
check "ACME path served over http (404 for unknown token, not redirect)" "$r" "404"

echo "--- Production vhosts (apps not deployed yet → honest 503) ---"
h=$(c "$D" /);          check "tolbazar.com answers 503 coming-soon" "$(status "$h")" 503
has "  … with text/html" "content-type: text/html" "$h"
has "  … with HSTS" "strict-transport-security" "$h"
has "  … with nosniff" "x-content-type-options: nosniff" "$h"
has "  … with frame deny" "x-frame-options: deny" "$h"
has "  … with request id" "x-request-id" "$h"
if grep -q "^x-robots-tag" <<<"$h"; then echo "FAIL  public site must stay indexable"; fail=$((fail+1)); else echo "PASS  public customer site is indexable (no X-Robots-Tag)"; pass=$((pass+1)); fi
if grep -q "^server: nginx/" <<<"$h"; then echo "FAIL  server version exposed"; fail=$((fail+1)); else echo "PASS  nginx version hidden"; pass=$((pass+1)); fi
r=$(curl -s "${K[@]}" -o /dev/null -w '%{http_code} %{redirect_url}' --resolve "www.$D:443:$IP" "https://www.$D/p?q=1")
check "www redirects to apex" "$r" "301 https://$D/p?q=1"
h=$(c "api.$D" /api/v1/health); check "api answers 503" "$(status "$h")" 503
has "  … as problem+json" "content-type: application/problem+json" "$h"
body=$(curl -s "${K[@]}" --resolve "api.$D:443:$IP" "https://api.$D/api/v1/health")
has "  … with stable error code" '"code":"SERVICE_UNAVAILABLE"' "$body"
h=$(c "vendor.$D" /); check "vendor answers 503" "$(status "$h")" 503
has "  … noindex" "x-robots-tag: noindex" "$h"
h=$(c "admin.$D" /);  check "admin answers 503" "$(status "$h")" 503
has "  … noindex" "x-robots-tag: noindex" "$h"

echo "--- Unknown hosts ---"
if curl -s -k -o /dev/null --max-time 5 --resolve "evil.example:443:$IP" https://evil.example/; then
  echo "FAIL  unknown SNI should be refused"; fail=$((fail+1)); else echo "PASS  unknown host TLS handshake refused"; pass=$((pass+1)); fi

echo "--- Staging protection ---"
h=$(c "$S" /); check "staging web requires basic auth" "$(status "$h")" 401
if [[ -n "${STAGING_BASIC:-}" ]]; then
  h=$(c "$S" / -u "$STAGING_BASIC"); check "staging web with credentials → 503 (not deployed)" "$(status "$h")" 503
  has "  … noindex" "x-robots-tag: noindex" "$h"
  h=$(c "$S" / -u "nobody:wrong"); check "staging web wrong credentials → 401" "$(status "$h")" 401
fi
h=$(c "api.$S" /api/v1/health); check "staging api without key → 403" "$(status "$h")" 403
if [[ -n "${STAGING_API_KEY:-}" ]]; then
  h=$(c "api.$S" /api/v1/health -H "X-Staging-Key: $STAGING_API_KEY"); check "staging api with key → 503 (not deployed)" "$(status "$h")" 503
  h=$(c "api.$S" /api/v1/health -H "X-Staging-Key: wrong"); check "staging api wrong key → 403" "$(status "$h")" 403
fi

echo "--- Rate limiting on auth endpoints (10/min, burst 5) ---"
codes=""; for _ in $(seq 1 12); do codes+="$(status "$(c "api.$D" /api/v1/auth/otp/request -X POST)") "; done
has "OTP endpoint returns 429 after burst" "429" "$codes"

if [[ "${WITH_FAKE_UPSTREAM:-0}" == 1 ]]; then
  echo "--- Routing to a live upstream (throwaway container, test only) ---"
  docker run -d --rm --name edge-smoke-fake-api --network tolbazar-prod_app --network-alias prod-api \
    nginx:1.27-alpine sh -c 'printf "server{listen 8000;location /{default_type application/json;return 200 \"{\\\"proto\\\":\\\"\$http_x_forwarded_proto\\\",\\\"rid\\\":\\\"\$http_x_request_id\\\"}\";}}" > /etc/nginx/conf.d/default.conf && nginx -g "daemon off;"' >/dev/null
  sleep 2
  body=$(curl -s "${K[@]}" --resolve "api.$D:443:$IP" "https://api.$D/api/v1/ping")
  has "api routes to prod-api upstream" '"proto":"https"' "$body"
  has "  … forwards a request id" '"rid":"[0-9a-f]\{32\}"' "$body"
  body=$(curl -s "${K[@]}" --resolve "$D:443:$IP" "https://$D/storage/media/products/x/md.webp")
  has "site-origin /storage/media routes to prod-api" '"proto":"https"' "$body"
  docker rm -f edge-smoke-fake-api >/dev/null
  sleep 1
  h=$(c "api.$D" /api/v1/ping); check "after upstream removed → back to 503" "$(status "$h")" 503
fi

echo "-------------------------------------------"
echo "RESULT: $pass passed, $fail failed"
[[ $fail -eq 0 ]]
