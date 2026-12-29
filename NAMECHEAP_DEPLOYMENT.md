# TolBazar — Namecheap VPS Deployment Runbook

> To try everything on a computer on your own network first, see `LOCAL_SERVER.md` (same containers and scripts).

> Phase 2, extended in Phase 15 (§9). Everything in this runbook except §1–§4 on the real server has been **tested locally** (see `DEVELOPMENT_STATUS.md`). **The real VPS has not been touched yet**: no access has been provided, so its specs are unknown and nothing is assumed.

## 0. Topology on one VPS

```mermaid
flowchart TB
  Internet((Internet)) -->|80/443 only| EDGE
  subgraph VPS[Namecheap VPS — Ubuntu, UFW: 22/80/443]
    EDGE[tolbazar-edge<br/>Nginx: TLS, headers, rate limits]
    subgraph PROD[tolbazar-prod]
      PAPP[app network<br/>api-http → php-fpm · queue · scheduler · 3 Next.js<br/><i>Phase 15 images</i>]
      PDATA[(data network — internal<br/>PostgreSQL+PostGIS · Redis · Meilisearch)]
    end
    subgraph STG[tolbazar-staging]
      SAPP[app network<br/><i>same images as prod</i>]
      SDATA[(data network — internal)]
    end
    EDGE --> PAPP
    EDGE --> SAPP
    PAPP --> PDATA
    SAPP --> SDATA
    BK[systemd timers<br/>backup every 6h · TLS renew 2×/day]
  end
  BK -->|age-encrypted| OFF[(Off-site object storage)]
```

| Environment | Hostnames | Protection |
|---|---|---|
| Production | `tolbazar.com`, `www.` (→ apex), `api.`, `vendor.`, `admin.` | public (vendor/admin are `noindex`) |
| Staging | `staging.tolbazar.com`, `api.staging.`, `vendor.staging.`, `admin.staging.` | web: HTTP basic auth. API: `X-Staging-Key` header (basic auth would collide with Bearer tokens). All `noindex` |
| Development | developer machine, `infra/scripts/stack.sh dev` | ports bound to 127.0.0.1 only |

**Staging on the same VPS** is acceptable only for the pilot, since the two environments compete for RAM. Recommendation: move staging to a second small VPS once the API is live. The scripts need no changes for that.

**Security invariants** (each one tested):
- Only Nginx publishes ports.
- PostgreSQL, Redis and Meilisearch live on `internal: true` networks with no internet route, and the edge cannot reach them.
- The DB runtime role cannot run DDL.
- Redis requires a password and never evicts queue keys.

## 1. Inspect the VPS (read-only)

```bash
scp infra/scripts/vps-inspect.sh root@<VPS_IP>:/root/
ssh root@<VPS_IP> 'bash /root/vps-inspect.sh' > vps-inspect.txt
```

Send `vps-inspect.txt` to the dev team. The script changes nothing. Sizing decisions made from it:

| Finding | Decision |
|---|---|
| RAM < 4 GB | No Meilisearch on the VPS (PostgreSQL full-text fallback); staging elsewhere |
| RAM 4–8 GB | prod + small staging; Meilisearch with 512 MB limit |
| RAM ≥ 8 GB | full stack incl. Meilisearch 1 GB |
| Spinning disk (ROTA=1) | Request SSD plan; PostgreSQL on HDD is a launch risk |
| Not Ubuntu 22.04/24.04 | Reinstall OS from the Namecheap panel (only if the VPS is empty) |
| cPanel/Plesk present | Do not co-host; request a clean VPS |

Starting values for `PG_SHARED_BUFFERS` etc. per RAM size are in `infra/compose/stack/stack.env.example`.

## 2. Harden the server

On your laptop, create the deploy key (never share the private part):

```bash
ssh-keygen -t ed25519 -f ~/.ssh/tolbazar_deploy -C tolbazar-deploy
scp ~/.ssh/tolbazar_deploy.pub infra/scripts/vps-harden.sh root@<VPS_IP>:/root/
```

On the VPS, review the dry run, then apply:

```bash
bash /root/vps-harden.sh --deploy-user tolbazar --pubkey-file /root/tolbazar_deploy.pub            # dry run: prints the plan only
bash /root/vps-harden.sh --deploy-user tolbazar --pubkey-file /root/tolbazar_deploy.pub --apply
```

**Keep the root session open** and test `ssh -i ~/.ssh/tolbazar_deploy tolbazar@<VPS_IP>` in a new terminal before closing it.

What it does:
- Installs packages and enables chrony; sets the timezone to UTC.
- Creates the deploy user with your key.
- Configures UFW **before** touching SSH: allows 22/80/443 and denies everything else.
- SSH: no root login, no passwords, `AllowUsers`, validated with `sshd -t` before reload. Handles Ubuntu 24.04 socket activation.
- fail2ban.
- Unattended security upgrades.
- Swap.
- sysctl tuning.
- Docker CE + Compose plugin from Docker's official repository, with log rotation and `no-new-privileges`.
- Creates `/opt/tolbazar`, `/etc/tolbazar` and `/var/backups/tolbazar`.

> Docker-published ports bypass UFW. This is why only Nginx publishes ports; never add `ports:` to data services.

## 3. Install the stack

```bash
sudo -iu tolbazar
git clone https://github.com/evazafghan/Tolbazar.com /opt/tolbazar/app   # SHA-256 repo: git ≥ 2.42 (Ubuntu 24.04 ok)
cd /opt/tolbazar/app

# Secrets: one env file per environment, mode 600, never in git
sudo install -m 600 -o root -g tolbazar infra/compose/stack/stack.env.example /etc/tolbazar/prod.env
sudo install -m 600 -o root -g tolbazar infra/compose/stack/stack.env.example /etc/tolbazar/staging.env
sudo install -m 600 -o root -g tolbazar infra/compose/edge/edge.env.example  /etc/tolbazar/edge.env
sudoedit /etc/tolbazar/prod.env      # STACK_NAME=tolbazar-prod, replace every CHANGE_ME (openssl rand -base64 36)
sudoedit /etc/tolbazar/staging.env   # STACK_NAME=tolbazar-staging, DIFFERENT secrets from prod
sudoedit /etc/tolbazar/edge.env      # STAGING_API_KEY, LETSENCRYPT_EMAIL
sudo htpasswd -B -c /etc/tolbazar/staging.htpasswd <name>   # apt install apache2-utils; or: openssl passwd -apr1

# Data services first (the application arrives with the first deploy, §9)
sudo infra/scripts/stack.sh prod up -d --wait postgres redis      # + meilisearch: sudo PROFILES=search … up -d --wait meilisearch
sudo infra/scripts/stack.sh staging up -d --wait postgres redis
sudo infra/scripts/edge.sh up                      # starts with self-signed placeholder certs
```

The env files are root-only (mode 600), so every script that reads them runs with `sudo`. Each env file needs, besides the database secrets, the application block of `stack.env.example`: `APP_KEY` (`php artisan key:generate --show`, or `echo base64:$(openssl rand -base64 32)`), `APP_URL`, `SITE_URL`, `MEDIA_ORIGIN`, `MEDIA_URL`, `EDGE_ALIAS_PREFIX` (`prod` / `staging`), `APP_ENV` (`production` / `staging`), and **different** fixed subnets per environment (`APP_SUBNET`, `FPM_SUBNET`, e.g. prod `172.30.10.0/24` + `172.30.11.0/24`, staging `172.30.20.0/24` + `172.30.21.0/24`). If `tolbazar-<env>_app` already exists without that subnet (created before Phase 15), stop the edge, `docker network rm tolbazar-<env>_app`, then run the stack and the edge again.

## 4. DNS and TLS

tolbazar.com currently serves a **Netlify "Coming soon" page**. Cut-over plan:

1. In the DNS panel (Namecheap or wherever the domain's nameservers point), **lower the TTL** of existing records to 300 s, one day ahead.
2. Add records pointing at the VPS (IPv4 `A`; add `AAAA` only if the VPS has working IPv6):
   - **Now** (nothing public changes): `api`, `vendor`, `admin`, `staging`, `api.staging`, `vendor.staging`, `admin.staging`.
   - **Later**, when the customer site is ready (Phase 6/15): `@` (apex) and `www`, replacing the Netlify records. Until then, the Netlify page stays live.
3. Issue certificates. Test against the Let's Encrypt staging CA first:

   ```bash
   infra/scripts/tls-issue.sh issue staging --dry-run && infra/scripts/tls-issue.sh issue staging
   ```

   Production certificates are issued only once the apex points at the VPS, because the prod certificate covers apex, `www`, `api`, `vendor` and `admin`:

   ```bash
   infra/scripts/tls-issue.sh issue prod
   ```

4. Enable automatic renewal:

   ```bash
   sudo cp infra/systemd/tolbazar-certbot-renew.* /etc/systemd/system/
   sudo systemctl daemon-reload && sudo systemctl enable --now tolbazar-certbot-renew.timer
   ```

5. Verify from your laptop:

   ```bash
   EDGE_IP=<VPS_IP> INSECURE=0 STAGING_API_KEY=… STAGING_BASIC=user:pass infra/tests/edge-smoke.sh
   ```

Raise HSTS from 1 day to 1 year (`snippets/security-headers.conf`) only after every subdomain has worked on HTTPS for a few weeks.

## 5. Backups

See `BACKUP_RECOVERY.md`. Backups must be running and a restore drill must have passed **before any real data** is stored.

## 6. Operations cheat-sheet

| Task | Command |
|---|---|
| Status | `infra/scripts/stack.sh prod ps` · `infra/scripts/edge.sh ps` |
| Logs | `infra/scripts/stack.sh prod logs -f --tail 100 postgres` |
| Reload Nginx after config change | `git pull && infra/scripts/edge.sh reload` (validates first) |
| psql (superuser, local socket) | `docker exec -it tolbazar-prod-postgres-1 psql -U postgres tolbazar` |
| Manual backup now | `sudo systemctl start tolbazar-backup@prod.service` |
| Deploy a release | `sudo infra/scripts/deploy.sh staging <sha>`, check staging, then `sudo infra/scripts/deploy.sh prod <sha>` (§9) |
| Roll back | `sudo infra/scripts/deploy.sh prod --rollback` (the tag deployed before the current one) |
| Deploy history | `/etc/tolbazar/<env>.deploys` |
| Create the first admin | `sudo infra/scripts/stack.sh prod run --rm php php artisan identity:create-admin +937XXXXXXXX --name="…"` |
| App logs | `sudo infra/scripts/stack.sh prod logs -f --tail 100 php queue scheduler api-http` |

**Forbidden without owner approval and a fresh verified backup:**
- `docker compose down -v`
- `docker volume rm`
- `DROP` / `TRUNCATE`
- Restoring over production

## 7. Monitoring (Phase 15)

Sized for one small VPS: no extra always-on services. Three layers, each alerting someone:

1. **Server checks every 5 minutes** — `infra/scripts/monitor.sh <env>` from `tolbazar-monitor@<env>.timer`:

   | Check | Problem when |
   |---|---|
   | Disk (`/` and Docker's directory) | over `MONITOR_DISK_MAX_PCT` (85 %) |
   | Memory | less than `MONITOR_MEM_MIN_MB` (300 MB) available |
   | Containers of the environment | not running, unhealthy, or restarted 3+ times |
   | `/api/v1/health` through the API's nginx | not `ok` (database or Redis down) |
   | Failed queue jobs (`failed_jobs`) | any in the last hour (`MONITOR_FAILED_JOBS_MAX`) |
   | Outbox | events waiting over `MONITOR_OUTBOX_MAX_MINUTES` (10): the scheduler is stuck |
   | Redis queues `sms`, `default` | over `MONITOR_QUEUE_MAX` (200) jobs waiting: the worker is stuck or too slow |
   | Last backup | older than `MONITOR_BACKUP_MAX_HOURS` (8) |
   | TLS certificate served for the API name | expires within 14 days, or is the self-signed placeholder |

   It pings `MONITOR_URL` (env file) when all pass and `<MONITOR_URL>/fail` with the list of problems otherwise (names and counts only, never settings). Use a dead-man's-switch service such as healthchecks.io: one check per environment, period 5 min, grace 10 min, alerts by e-mail or a messaging app. A dead server or a stopped timer then alerts too, because the pings stop.

   ```bash
   sudo cp infra/systemd/tolbazar-monitor@.* /etc/systemd/system/
   sudo systemctl daemon-reload && sudo systemctl enable --now tolbazar-monitor@prod.timer tolbazar-monitor@staging.timer
   sudo infra/scripts/monitor.sh prod                 # run by hand: prints every check
   journalctl -u tolbazar-monitor@prod -n 50
   ```

2. **Backups** — their own dead-man's switch (`HEALTHCHECK_URL` in `backup-<env>.env`, `BACKUP_RECOVERY.md`).
3. **From outside** — an uptime monitor (any provider, 1–5 min) on `https://api.tolbazar.com/api/v1/health`, `https://tolbazar.com/`, `https://vendor.tolbazar.com/` and `https://admin.tolbazar.com/`. It catches what the server cannot see about itself: DNS, the edge, the network path. Let's Encrypt also e-mails before a certificate expires.

**Logs** stay on the VPS: every container logs to stdout/stderr (Laravel `LOG_CHANNEL=stderr`), kept by Docker's `json-file` driver (20 MB × 5 per container; 50 MB × 5 for the edge). Read them with `stack.sh <env> logs`. **Not built:** error reporting (Sentry or a self-hosted alternative) and shipping logs off the server; both need an owner decision on a provider, since they send request data to a third party.

## 8. CI/CD
- `.github/workflows/infra.yml` runs on every PR:
  - shellcheck
  - gitleaks
  - Compose validation
  - the Phase 1 schema checks
  - stack + edge boot with the 30 edge smoke checks
  - a full backup → restore drill
- `.github/workflows/images.yml` (Phase 15) on every PR that touches the backend, web apps or infra, and on `main`:
  - builds the five images (`api`, `api-http`, `web-customer`, `web-vendor`, `web-admin`)
  - checks them: non-root user, no `.env`, tests or dev packages, the PHP extensions the API needs
  - deploys them with `infra/scripts/deploy.sh dev` on a throwaway stack (migrations as the owner role, health checks, web apps calling the API), then checks photo serving, private files staying private, the queue worker (an OTP request) and the scheduler
  - on `main` only, pushes them to GHCR as `ghcr.io/evazafghan/tolbazar-<image>:<commit sha>`
- Deploying stays a manual, reviewed step on the VPS (§9). An automatic SSH deploy from GitHub is not set up: it would put a key that can change production into GitHub. The owner can decide on it later.

## 9. Application deploys (Phase 15)

**Images.** CI builds them (§8). The VPS pulls them from GHCR: if the packages are private, log in once with a read-only token (`sudo docker login ghcr.io -u <user>`, a fine-grained token with `read:packages` only). Web images are built for the production domain (their Content-Security-Policy and prerendered links name `https://tolbazar.com`); staging runs exactly the same images, so what was tested is what goes live. Staging photos come from its own origin, which the policy allows (`'self'`).

**Containers** (`infra/compose/stack/compose.yml`, profile `app`, always on for prod and staging):

| Service | Image | Networks | Notes |
|---|---|---|---|
| `api-http` | `tolbazar-api-http` (nginx, uid 101) | `fpm`, `app` (alias `<env>-api`) | serves `/storage/media/` read-only with a one-year immutable cache, 404 for anything else under `/storage/`, only `index.php` runs |
| `php` | `tolbazar-api` (php-fpm, www-data) | `fpm`, `data` | `PHP_FPM_MAX_CHILDREN` (~60 MB each) |
| `queue` | `tolbazar-api` | `data`, `egress` | `queue:work redis --queue=sms,default` (OTP SMS jobs use `sms`) |
| `scheduler` | `tolbazar-api` | `data` | `schedule:work` (outbox, reservations, auctions, orders, partitions…) |
| `web-customer` / `web-vendor` / `web-admin` | `tolbazar-web-*` (node) | `app` (aliases `<env>-web-*`) | read-only root filesystem (Next.js keeps regenerated pages and fetched data in memory only, `isrFlushToDisk: false`, so it never writes under `.next/`; the `images` workflow fails if a site logs a write error); `API_URL=http://<env>-api:8000/api/v1` |

The API containers get their whole configuration from the env file through Compose (no `.env` inside the image). The entrypoint refuses to start without `APP_KEY`, `APP_URL`, database or Redis settings, and refuses `APP_DEBUG=true` in production. Photos and verification documents live on the `storage` volume (`/app/storage/app`). `TRUSTED_PROXIES` is set to `APP_SUBNET,FPM_SUBNET`, so the client address comes from `X-Forwarded-For` only when the edge, a web app or `api-http` sent it. Realtime (Reverb) is not built; the edge's `/app/` route answers 503 until it is.

**Deploy** — `sudo infra/scripts/deploy.sh <staging|prod> <commit sha>`:

1. encrypted off-site database backup (`/etc/tolbazar/backup-<env>.env`); the deploy stops if it fails
2. pull the images for that SHA
3. one-off container of the **new** image as `tolbazar_owner`: `migrate --force`, `audit:partitions`, `delivery:ensure-partitions`. The running containers keep `tolbazar_app` (DML only)
4. start the new containers and wait for their health checks
5. smoke checks: `/api/v1/health` through `api-http`, each website answers, the customer website reaches the API
6. `permission:cache-reset`, then `TAG=<sha>` is written to the env file and the deploy is logged in `/etc/tolbazar/<env>.deploys`

If step 4 or 5 fails, the previous tag is started again and checked. **Migrations are not reversed**, so every migration must keep the previous release working: add columns and tables in one release, remove old ones in a later release. A migration that fails is rolled back by PostgreSQL and the old containers keep running. `deploy.sh <env> --rollback` starts the tag deployed before the current one.

This was tested locally: a clean deploy, a broken release (the API container exits) rolled back automatically to the previous tag, and a manual `--rollback`.

**After every deploy, smoke-test through the edge** — `infra/tests/app-smoke.sh` (45 checks, GET requests only, nothing written):

```bash
EDGE_IP=<VPS_IP> INSECURE=0 infra/tests/app-smoke.sh                                   # production
EDGE_IP=<VPS_IP> INSECURE=0 ENVIRONMENT=staging STAGING_BASIC=user:pass STAGING_API_KEY=… infra/tests/app-smoke.sh
```

It checks the API (health, a public list, RFC 9457 errors without framework details, `.env` not served), the three websites (default-locale redirect, staff sites sending signed-out visitors to sign-in, Pashto right-to-left, Dari, English, CSP, indexing rules), each security header sent exactly once, one request id shared by the edge and the API, photos on the site origin with a one-year cache, private documents never served, and HTTP → HTTPS. Add `MEDIA_TEST_PATH=<a real photo path>` to check a photo too. The `images` workflow runs it on every PR against a production-mode stack behind the edge.

**Headers:** the edge adds its baseline security headers only when the app has not sent its own, so each site's policy wins (the vendor and admin sites send `Referrer-Policy: no-referrer` and deny geolocation). The edge alone decides `X-Robots-Tag` (staging never indexed). The API reuses the edge's request id, so one id appears in the edge's access log, the API's logs and the `X-Request-Id` / `trace_id` the client sees. The client address the API records is the visitor's, not a proxy's; a visitor's own `X-Forwarded-For` is ignored (tested locally).

**After the first deploy:** create the first admin (`identity:create-admin`, §6); if Meilisearch is on, create its limited key (below) and run `search:reindex`.

**Search** (Phase 5): create a Meilisearch API key limited to the `tolbazar_offers` index (actions `search`, `documents.*`, `indexes.*`, `settings.*`, `tasks.get`) from `MEILI_MASTER_KEY`, and put it in `MEILISEARCH_KEY`; the master key never goes into the API container. After the first deploy, and after any change to the search settings, run `php artisan search:reindex` (it fills a temporary index and swaps it in, so search stays up). If Meilisearch is unavailable for a long time, `SEARCH_DRIVER=database` switches to the PostgreSQL fallback without a deploy.

**Photos and documents.** Product photos use the `media` disk (`storage/app/public/media`) and verification documents the private `documents` disk (`storage/app/private/documents`), both on the `storage` volume. `MEDIA_URL=https://tolbazar.com/storage/media` keeps photos on the site's own origin (a second origin costs a full connection setup on 3G). The backup job archives the `storage` volume with the database (encrypted, same off-site set; `BACKUP_RECOVERY.md` §2). Moving to S3-compatible storage later is a configuration change (`MEDIA_DISK`, `MEDIA_URL`, `DOCUMENTS_DISK`) plus a one-time copy.

**SMS.** Production refuses the `log` and `array` SMS drivers, so `APP_ENV=production` needs a real provider, which the owner has not chosen yet. Staging runs with `APP_ENV=staging` and `SMS_DRIVER=log` (codes appear in `stack.sh staging logs queue`).

Never run `migrate:fresh`, `migrate:reset` or `db:wipe` against production (CLAUDE.md rule 12).
