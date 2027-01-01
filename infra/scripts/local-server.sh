#!/usr/bin/env bash
# TolBazar on a local Linux server (a trial on your own network, before the VPS). LOCAL_SERVER.md explains it.
#
#   sudo infra/scripts/local-server.sh install [--domain tolbazar.lan] [--tag <commit sha> | --build] [--no-demo]
#   sudo infra/scripts/local-server.sh update  [--tag <commit sha> | --build]
#   sudo infra/scripts/local-server.sh code <phone>         # latest sign-in code sent to that phone
#   sudo infra/scripts/local-server.sh admin <phone>        # create an admin account (password + 2FA, shown once)
#   sudo infra/scripts/local-server.sh apps                 # how to build the phone apps for this server
#   sudo infra/scripts/local-server.sh status | stop | start
#
# It runs the same containers, edge proxy and deploy script as the VPS, as the "staging" environment:
#   - names <domain>, api.<domain>, vendor.<domain>, admin.<domain>, pointed at this server by each device's
#     hosts file (or your router's DNS); HTTPS with a certificate from a local certificate authority made here,
#     which you install once on each device;
#   - the websites ask for a username and password first (staging protection), printed at the end;
#   - SMS is NOT sent: sign-in codes are written to the log (APP_ENV=staging, SMS_DRIVER=log), read them with
#     "code <phone>". Production refuses this driver;
#   - before every deploy a plain database dump goes to /var/backups/tolbazar (this server only, not off-site).
# With demo data (default): DEMO stores, products and vendor accounts with publicly known passwords. Use it on a
# private network only, never on the internet.
#
# Images: --tag pulls the images CI built for that commit of main (needs "docker login ghcr.io" first);
# --build builds them here from this checkout (BUILD_ARGS="--build-arg ..." are passed to docker build).
# Default: --tag with this checkout's commit.
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
REPO="$(cd "$HERE/../.." && pwd)"
CONF="${TOLBAZAR_ETC:-/etc/tolbazar}"
ENV_FILE="$CONF/staging.env"
EDGE_ENV="$CONF/edge.env"
LOGIN_FILE="$CONF/local-server-login.txt"
BACKUP_DIR="${LOCAL_BACKUP_DIR:-/var/backups/tolbazar}"
export ENV_FILE

log() { printf '\n== %s\n' "$*"; }
die() { printf 'local-server: %s\n' "$*" >&2; exit 1; }
stack() { ENV_FILE="$ENV_FILE" "$HERE/stack.sh" staging "$@"; }
edge() { ENV_FILE="$EDGE_ENV" "$HERE/edge.sh" "$@"; }
# Restarts the proxy and waits until it answers again (it is recreated, so for a few seconds nothing listens).
edge_up() {
  edge up
  local _
  for _ in $(seq 1 45); do
    [[ "$(docker inspect -f '{{.State.Health.Status}}' tolbazar-edge-nginx-1 2>/dev/null)" == healthy ]] && return 0
    sleep 2
  done
  edge logs --tail 30 nginx >&2 || true
  die "the edge proxy did not become healthy"
}
env_value() { sed -n "s/^$1=\\([^ #]*\\).*/\\1/p" "$2" | tail -n 1; }
rand() { openssl rand -hex "${1:-24}"; }
# The checkout usually belongs to the user who cloned it, not root: git refuses that under sudo unless told.
git_() { git -c safe.directory="$REPO" -C "$REPO" "$@"; }

need_root() { [[ $EUID -eq 0 ]] || die "run it with sudo (it writes $CONF and starts containers)"; }

preflight() {
  command -v docker >/dev/null || die "Docker is not installed: https://docs.docker.com/engine/install/"
  docker info >/dev/null 2>&1 || die "Docker is installed but not running (sudo systemctl start docker)"
  docker compose version >/dev/null 2>&1 || die "the Docker Compose plugin is missing (package docker-compose-plugin)"
  command -v openssl >/dev/null || die "openssl is missing"
  local mem; mem=$(awk '/MemTotal/{print int($2/1024)}' /proc/meminfo)
  (( mem >= 3500 )) || echo "warning: ${mem} MB of memory; 4 GB or more is recommended" >&2
  local free; free=$(df -Pm /var/lib/docker 2>/dev/null | awk 'NR==2{print $4}')
  [[ -z "$free" ]] || (( free >= 10000 )) || echo "warning: only ${free} MB free for Docker; 10 GB or more is recommended" >&2
}

ports_free() {
  docker ps --format '{{.Names}}' | grep -qx tolbazar-edge-nginx-1 && return 0   # our own edge, restarted below
  local p
  for p in 80 443; do
    if (ss -ltnH "sport = :$p" 2>/dev/null || true) | grep -q .; then
      die "port $p is already in use on this server (another web server?). Stop it first: sudo ss -ltnp 'sport = :$p'"
    fi
  done
}

server_ip() {
  { ip -4 route get 1.1.1.1 2>/dev/null | awk '{for(i=1;i<NF;i++) if($i=="src"){print $(i+1); exit}}'; } ||
    { hostname -I 2>/dev/null | awk '{print $1}'; } || true
}

write_env_files() {
  local domain="$1"
  install -d -m 700 "$CONF"
  if [[ -e "$ENV_FILE" ]]; then
    echo "keeping $ENV_FILE (delete it only if you also want new database passwords)"
  else
    # Every secret is new and random; the file never leaves this server.
    sed -e "s/^STACK_NAME=.*/STACK_NAME=tolbazar-staging/" \
        -e "s/^PG_SUPERUSER_PASSWORD=.*/PG_SUPERUSER_PASSWORD=$(rand)/" \
        -e "s/^PG_OWNER_PASSWORD=.*/PG_OWNER_PASSWORD=$(rand)/" \
        -e "s/^PG_APP_PASSWORD=.*/PG_APP_PASSWORD=$(rand)/" \
        -e "s/^PG_READONLY_PASSWORD=.*/PG_READONLY_PASSWORD=$(rand)/" \
        -e "s/^REDIS_PASSWORD=.*/REDIS_PASSWORD=$(rand)/" \
        -e "s/^MEILI_MASTER_KEY=.*/MEILI_MASTER_KEY=$(rand)/" \
        -e "s/^TAG=.*/TAG=/" \
        -e "s/^EDGE_ALIAS_PREFIX=.*/EDGE_ALIAS_PREFIX=staging/" \
        -e "s/^APP_ENV=.*/APP_ENV=staging                    # local trial server: sign-in codes go to the log/" \
        -e "s|^APP_KEY=.*|APP_KEY=base64:$(openssl rand -base64 32)|" \
        -e "s|^APP_URL=.*|APP_URL=https://api.$domain|" \
        -e "s|^SITE_URL=.*|SITE_URL=https://$domain|" \
        -e "s|^MEDIA_ORIGIN=.*|MEDIA_ORIGIN=https://$domain|" \
        -e "s|^MEDIA_URL=.*|MEDIA_URL=https://$domain/storage/media|" \
        -e "s|^APP_SUBNET=.*|APP_SUBNET=172.30.20.0/24|" \
        -e "s|^FPM_SUBNET=.*|FPM_SUBNET=172.30.21.0/24|" \
        "$REPO/infra/compose/stack/stack.env.example" > "$ENV_FILE.new"
    if grep -qE '^[A-Z_]+=.*CHANGE_ME' "$ENV_FILE.new"; then
      local left; left="$(grep -E '^[A-Z_]+=.*CHANGE_ME' "$ENV_FILE.new" | head -1)"; rm -f "$ENV_FILE.new"
      die "stack.env.example has a setting this script does not fill in: ${left%%=*}"
    fi
    chmod 600 "$ENV_FILE.new"; mv "$ENV_FILE.new" "$ENV_FILE"
    echo "wrote $ENV_FILE"
  fi
  if [[ -e "$EDGE_ENV" ]]; then
    echo "keeping $EDGE_ENV"
  else
    local user=tolbazar pass; pass="$(rand 9)"
    printf '%s:%s\n' "$user" "$(openssl passwd -apr1 "$pass")" > "$CONF/staging.htpasswd"
    chmod 644 "$CONF/staging.htpasswd"   # read by nginx in its container; holds a hash, not the password
    cat > "$EDGE_ENV" <<EOF
# Written by infra/scripts/local-server.sh (local trial server).
PROD_DOMAIN=prod.$domain
STAGING_DOMAIN=$domain
STAGING_API_KEY=$(rand)
STAGING_HTPASSWD_FILE=$CONF/staging.htpasswd
SELFSIGNED_DIR=$CONF/selfsigned
EDGE_BIND=${EDGE_BIND:-0.0.0.0}   # every address, so phones and computers on the network can reach it
LETSENCRYPT_EMAIL=CHANGE_ME@example.com   # not used on a local server (no public DNS)
EOF
    chmod 600 "$EDGE_ENV"
    printf 'Website login (asked before every website): %s / %s\n' "$user" "$pass" > "$LOGIN_FILE"
    chmod 600 "$LOGIN_FILE"
    echo "wrote $EDGE_ENV"
  fi
}

# A local certificate authority, so each device trusts all four names after one install.
write_certificates() {
  # The CA's key stays outside $dir, which the proxy container mounts.
  local domain="$1" dir="$CONF/selfsigned" ca="$CONF/local-ca"
  install -d -m 755 "$dir"; install -d -m 700 "$ca"
  if [[ ! -s "$ca/local-ca.key" ]]; then
    openssl req -x509 -newkey rsa:3072 -nodes -days 3650 -sha256 -subj "/CN=TolBazar local server CA ($domain)" \
      -addext "basicConstraints=critical,CA:TRUE" -addext "keyUsage=critical,keyCertSign,cRLSign" \
      -keyout "$ca/local-ca.key" -out "$ca/local-ca.crt" >/dev/null 2>&1
    chmod 600 "$ca/local-ca.key"; chmod 644 "$ca/local-ca.crt"
  fi
  if [[ ! -s "$dir/staging.crt" ]] || ! openssl x509 -in "$dir/staging.crt" -noout -checkend 2592000 >/dev/null; then
    local ext; ext="$(mktemp)"
    printf 'subjectAltName=DNS:%s,DNS:www.%s,DNS:api.%s,DNS:vendor.%s,DNS:admin.%s\nextendedKeyUsage=serverAuth\nbasicConstraints=CA:FALSE\n' \
      "$domain" "$domain" "$domain" "$domain" "$domain" > "$ext"
    openssl req -newkey rsa:2048 -nodes -subj "/CN=$domain" -keyout "$dir/staging.key" -out "$dir/staging.csr" >/dev/null 2>&1
    # 397 days: the longest a browser accepts for a server certificate.
    openssl x509 -req -in "$dir/staging.csr" -CA "$ca/local-ca.crt" -CAkey "$ca/local-ca.key" -CAserial "$ca/serial" -CAcreateserial \
      -days 397 -sha256 -extfile "$ext" -out "$dir/staging.crt" >/dev/null 2>&1
    rm -f "$ext" "$dir/staging.csr"
    chmod 644 "$dir/staging.crt"; chmod 640 "$dir/staging.key"
    chgrp 101 "$dir/staging.key" 2>/dev/null || chmod 644 "$dir/staging.key"   # nginx's group in its image
    echo "certificate for $domain, api.$domain, vendor.$domain, admin.$domain (valid 397 days; 'update' renews it)"
  fi
}

have_images() {
  local t
  for t in api api-http web-customer web-vendor web-admin; do docker image inspect "$1-$t:$2" >/dev/null 2>&1 || return 1; done
}

LOCAL_IMAGES=0
images() {
  local mode="$1" tag="$2" repo
  repo="$(env_value IMAGE_REPO "$ENV_FILE")"
  if [[ "$mode" == build ]]; then
    log "building the images from this checkout ($tag; this takes a while)"
    local domain; domain="$(env_value STAGING_DOMAIN "$EDGE_ENV")"
    local t
    for t in api api-http; do
      # shellcheck disable=SC2086
      docker build ${BUILD_ARGS:-} --target "$t" -t "$repo-$t:$tag" "$REPO/backend"
    done
    for t in customer vendor admin; do
      # shellcheck disable=SC2086
      docker build ${BUILD_ARGS:-} --build-arg "APP=$t" --build-arg "MEDIA_ORIGIN=https://$domain" \
        --build-arg "SITE_URL=https://$domain" -t "$repo-web-$t:$tag" "$REPO/web"
    done
  elif have_images "$repo" "$tag"; then
    log "the images for $tag are already on this server"
    LOCAL_IMAGES=1
  else
    log "checking that the images for $tag can be downloaded"
    docker manifest inspect "$repo-api:$tag" >/dev/null 2>&1 || die "cannot download $repo-api:$tag.
  - Sign in to GitHub's registry first: echo <token> | docker login ghcr.io -u <github user> --password-stdin
    (a token with the read:packages permission)
  - Images exist only for commits on main that CI built: git checkout main && git pull, then run this again.
  - Or build them here instead: add --build"
  fi
}

# The edge proxy creates tolbazar-staging_app without a subnet when it starts before this environment exists
# (an earlier proxy on this machine). stack.sh then refuses it; replace it while nothing is attached to it.
fix_network() {
  local n=tolbazar-staging_app want actual
  want="$(env_value APP_SUBNET "$ENV_FILE")"
  actual="$(docker network inspect -f '{{range .IPAM.Config}}{{.Subnet}}{{end}}' "$n" 2>/dev/null)" || return 0
  [[ -z "$want" || "$actual" == "$want" ]] && return 0
  if [[ "$(docker network inspect -f '{{len .Containers}}' "$n")" == 0 ]]; then
    echo "re-creating $n with subnet $want (was $actual, unused)"
    docker network rm "$n" >/dev/null
  else
    die "$n has subnet $actual but should have $want, and containers use it: docker network inspect $n"
  fi
}

deploy() {
  local mode="$1" tag="$2"
  fix_network
  local skip=0; [[ "$mode" == build || "$LOCAL_IMAGES" == 1 ]] && skip=1
  log "deploying $tag (backup, migrations, start, health checks)"
  SKIP_PULL=$skip LOCAL_BACKUP_DIR="$BACKUP_DIR" "$HERE/deploy.sh" staging "$tag"
}

demo_data() {
  local marker="$CONF/local-server-demo-seeded"
  [[ -e "$marker" ]] && { echo "demo data already loaded"; return; }
  log "loading DEMO data (stores, products, vendor accounts)"
  local pw; pw="$(env_value PG_OWNER_PASSWORD "$ENV_FILE")"
  stack run --rm --no-deps -T -e DB_USERNAME=tolbazar_owner -e DB_PASSWORD="$pw" php sh -c \
    'php artisan db:seed --class=DemoCatalogSeeder --force && php artisan db:seed --class=DemoVendorSeeder --force'
  stack exec -T php php artisan outbox:dispatch --no-interaction >/dev/null
  stack exec -T php php artisan search:reindex --no-interaction >/dev/null
  date -u +%FT%TZ > "$marker"
}

summary() {
  local domain ip; domain="$(env_value STAGING_DOMAIN "$EDGE_ENV")"; ip="$(server_ip)"
  cat <<EOF

TolBazar is running on this server.

1. On each computer or phone that should open it, point the names at this server (${ip:-<server IP>}).
   Add this line to the hosts file (Linux/macOS: /etc/hosts, Windows: C:\\Windows\\System32\\drivers\\etc\\hosts),
   or add the four names to your router's DNS:
     ${ip:-<server IP>}  $domain api.$domain vendor.$domain admin.$domain
2. Install the certificate authority once per device, so HTTPS works without warnings:
     $CONF/local-ca/local-ca.crt   (LOCAL_SERVER.md, "Trust the certificate")
3. Open:
     customer website  https://$domain
     vendor website    https://vendor.$domain
     admin website     https://admin.$domain   (create an account first: sudo $0 admin <phone>)
   $(cat "$LOGIN_FILE" 2>/dev/null || echo "Website login: see $LOGIN_FILE")
4. Sign-in codes are not sent by SMS here. Read them with:  sudo $0 code <phone>
EOF
  [[ -e "$CONF/local-server-demo-seeded" ]] && cat <<EOF
   DEMO accounts: vendor owners 0799000001 and 0799000002, password demo-vendor-password (then a code);
   vendor staff 0799008001 (code only). Any other phone number signs up as a new customer.
EOF
  echo
}

parse_image_args() {
  MODE=pull; TAG_ARG=""
  while [[ $# -gt 0 ]]; do
    case "$1" in
      --tag) TAG_ARG="${2:?--tag needs a commit SHA}"; shift 2 ;;
      --build) MODE=build; shift ;;
      --domain) DOMAIN="${2:?--domain needs a name}"; shift 2 ;;
      --no-demo) DEMO=0; shift ;;
      *) die "unknown option: $1" ;;
    esac
  done
  if [[ "$MODE" == build ]]; then
    TAG="$(git_ rev-parse --short=12 HEAD 2>/dev/null || date -u +%Y%m%d%H%M)-local"
  else
    TAG="${TAG_ARG:-$(git_ rev-parse HEAD)}" || die "cannot read this checkout's commit; give one with --tag <commit sha>"
  fi
}

cmd="${1:-}"; [[ $# -gt 0 ]] && shift
case "$cmd" in
  install)
    need_root; DOMAIN=tolbazar.lan; DEMO=1; parse_image_args "$@"
    [[ "$DOMAIN" =~ ^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$ ]] || die "not a domain name: $DOMAIN"
    preflight; ports_free
    log "settings and secrets in $CONF"
    write_env_files "$DOMAIN"
    write_certificates "$(env_value STAGING_DOMAIN "$EDGE_ENV")"
    images "$MODE" "$TAG"
    deploy "$MODE" "$TAG"
    log "starting the edge proxy (ports 80 and 443)"
    edge_up
    [[ "$DEMO" == 1 ]] && demo_data
    summary
    ;;
  update)
    need_root; DOMAIN=""; DEMO=0; parse_image_args "$@"
    [[ -r "$ENV_FILE" ]] || die "not installed yet: run install first"
    preflight
    write_certificates "$(env_value STAGING_DOMAIN "$EDGE_ENV")"
    images "$MODE" "$TAG"
    deploy "$MODE" "$TAG"
    edge_up
    ;;
  code)
    need_root; phone="${1:?usage: code <phone>, e.g. code 0799000001}"
    digits="${phone//[^0-9]/}"; digits="${digits#0}"; digits="${digits#93}"
    # The log SMS driver writes to storage/logs/sms-<day>.log in the container that sent it (normally the queue worker).
    line="$(for svc in queue php; do stack exec -T "$svc" sh -c 'cat storage/logs/sms-*.log 2>/dev/null' || true; done |
      grep -F 'DEV SMS' | grep -F "$digits" | sort | tail -n 1)"
    [[ -n "$line" ]] || die "no code sent to $phone yet (ask for one on the sign-in page first)"
    grep -oE '[0-9]{6}' <<<"${line#*message}" | head -n 1
    ;;
  admin)
    need_root; phone="${1:?usage: admin <phone>}"
    stack exec php php artisan identity:create-admin "$phone"
    ;;
  apps)
    # Debug builds only: they trust the certificate authority installed on the phone (network_security_config.xml).
    need_root; domain="$(env_value STAGING_DOMAIN "$EDGE_ENV")"; key="$(env_value STAGING_API_KEY "$EDGE_ENV")"
    cat <<EOF
Build the phone apps for this server on a computer with Flutter and the Android SDK (mobile/README.md):
  cd mobile/apps/customer && flutter build apk --debug --dart-define=API_URL=https://api.$domain/api/v1 --dart-define=STAGING_KEY=$key
  cd mobile/apps/driver   && flutter build apk --debug --dart-define=API_URL=https://api.$domain/api/v1 --dart-define=STAGING_KEY=$key
The phone needs the four names (router DNS) and the certificate authority installed (LOCAL_SERVER.md).
The key is in the app: give these builds only to people who may use this server.
EOF
    ;;
  status) need_root; stack ps; edge ps ;;
  stop)   need_root; edge stop; stack stop ;;
  start)  need_root; stack up -d --wait; edge_up ;;
  *) sed -n '2,9p' "$0"; exit 2 ;;
esac
