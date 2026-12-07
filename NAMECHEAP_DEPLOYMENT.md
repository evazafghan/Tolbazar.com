# TolBazar — Namecheap VPS Deployment Runbook

> Phase 2. Everything in this runbook except §1–§4 on the real server has been **tested locally** (see `DEVELOPMENT_STATUS.md`). **The real VPS has not been touched yet**: no access has been provided, so its specs are unknown and nothing is assumed.

## 0. Topology on one VPS

```mermaid
flowchart TB
  Internet((Internet)) -->|80/443 only| EDGE
  subgraph VPS[Namecheap VPS — Ubuntu, UFW: 22/80/443]
    EDGE[tolbazar-edge<br/>Nginx: TLS, headers, rate limits]
    subgraph PROD[tolbazar-prod]
      PAPP[app network<br/>api · queue · scheduler · reverb · 3 Next.js<br/><i>Phase 3+</i>]
      PDATA[(data network — internal<br/>PostgreSQL+PostGIS · Redis · Meilisearch)]
    end
    subgraph STG[tolbazar-staging]
      SAPP[app network<br/><i>Phase 3+</i>]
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

infra/scripts/stack.sh prod up -d --wait          # add PROFILES=search if RAM allows
infra/scripts/stack.sh staging up -d --wait
infra/scripts/edge.sh up                           # starts with self-signed placeholder certs
```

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
| Update images | bump the tag in compose, `stack.sh prod pull && stack.sh prod up -d --wait`, take a backup first |

**Forbidden without owner approval and a fresh verified backup:**
- `docker compose down -v`
- `docker volume rm`
- `DROP` / `TRUNCATE`
- Restoring over production

## 7. Monitoring (Phase 2 baseline → Phase 15 full)
- **Now:**
  - Docker health checks on every service.
  - Backup dead-man's switch (`HEALTHCHECK_URL`, e.g. healthchecks.io).
  - Let's Encrypt expiry e-mails.
- **Recommended at once:** an external uptime monitor on `https://api.tolbazar.com/api/v1/health` once the API exists.
- **Phase 15:**
  - Metrics and alerts (node exporter + Prometheus/Grafana, or a hosted equivalent sized to the VPS).
  - Error reporting (Sentry or a self-hosted alternative).
  - Log shipping.

## 8. CI/CD
- `.github/workflows/infra.yml` runs on every PR:
  - shellcheck
  - gitleaks
  - Compose validation
  - the Phase 1 schema checks
  - stack + edge boot with the 30 edge smoke checks
  - a full backup → restore drill
- Automated deployment (GitHub Actions → SSH deploy with a restricted key) is added in Phase 3, when there is application code to deploy.

## Application deploy step: database migrations (from Phase 3)

The API container connects as **`tolbazar_app`** (DML only). Schema changes run as a separate one-off step with the owner role, before the new API version starts:

```bash
# one-off container from the new API image, owner credentials only for this command
DB_USERNAME=tolbazar_owner DB_PASSWORD=… php artisan migrate --force
DB_USERNAME=tolbazar_owner DB_PASSWORD=… php artisan audit:partitions   # audit_logs partitions, 12 months ahead
DB_USERNAME=tolbazar_owner DB_PASSWORD=… php artisan delivery:ensure-partitions   # driver_locations partitions, 3 months ahead
```

**Queue worker:** run `php artisan queue:work redis --queue=sms,default` (OTP SMS jobs use the `sms` queue; a worker listening only on `default` would never send them). Run the scheduler (`php artisan schedule:work`) for `outbox:dispatch` (also feeds the search index), `inventory:expire-reservations` and `search:refresh-discounts`.

**After migrations:** `php artisan permission:cache-reset` (roles/permissions are seeded by migrations).

**Search** (Phase 5): create a Meilisearch API key limited to the `tolbazar_offers` index (actions `search`, `documents.*`, `indexes.*`, `settings.*`, `tasks.get`) from `MEILI_MASTER_KEY`, and put it in `MEILISEARCH_KEY`; the master key never goes into the API container. After the first deploy, and after any change to the search settings, run `php artisan search:reindex` (it fills a temporary index and swaps it in, so search stays up). If Meilisearch is unavailable for a long time, `SEARCH_DRIVER=database` switches to the PostgreSQL fallback without a deploy.

**Product photos** (Phase 5) go to the `media` disk (`storage/app/public/media`, owner decision: VPS disk for now). Mount it on a persistent volume and add it to the backups. Set `MEDIA_URL=https://tolbazar.com/storage/media` so photos load from the **site's own origin**: a second origin costs a full connection setup before the main product photo on 3G (Phase 6 Lighthouse finding). The edge already routes `/storage/media/` on `tolbazar.com` (and staging) to the API container, which must serve it **read-only**, without PHP execution, with `Cache-Control: public, max-age=31536000, immutable` (file names are unique UUIDs). Serving the volume directly from the edge Nginx is the later optimisation. Moving to S3-compatible storage later is a configuration change (`MEDIA_DISK`, `MEDIA_URL`) plus a one-time copy. The PHP image needs GD with WebP and JPEG (and libavif for AVIF renditions) and the `exif` extension.

**API behind the edge** (Phase 6): set `TRUSTED_PROXIES` to the edge network's CIDR (e.g. `172.18.0.0/16`; never `*`) so rate limits and audit logs see the client IP from `X-Forwarded-For`, which both the edge and the customer website's server-side calls send.

**Customer website** (Phase 6, `web/apps/customer`, Next.js `output: standalone`, port 3000, Compose alias `prod-web-customer`). Build-time variables, because the Content-Security-Policy is computed at build: `MEDIA_ORIGIN=https://tolbazar.com` (must match `MEDIA_URL`'s origin). Runtime: `API_URL=http://prod-api:8000/api/v1` (internal network only; the browser never calls the API directly, ADR-11), `SITE_URL=https://tolbazar.com`, `NODE_ENV=production`. Session and cart cookies are `__Host-` prefixed and `Secure`, so the site only works over HTTPS. Never set `MEDIA_PROXY_TARGET` in production (it is a dev/test-only rewrite).

**Verification documents** (Phase 4) are stored on the private `documents` disk (`storage/app/private/documents`). Mount it on a persistent volume and include it in backups until object storage is chosen (Phase 5), then set `DOCUMENTS_DISK` to the private S3 bucket.

Take a fresh backup first (`systemctl start tolbazar-backup@prod`) and check that it uploaded. Never run `migrate:fresh`, `migrate:reset` or `db:wipe` against production (CLAUDE.md rule 12). The API image and its Compose service arrive with the first deployable build. Until then this section is the contract the deploy script must follow.
