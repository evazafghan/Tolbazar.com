# TolBazar — Go-live checklist

> Phase 15 exit criterion (`DEVELOPMENT_ROADMAP.md`): this checklist **signed by the owner**.
> Status on 2026-12-19: ✅ done · 🟡 partly done · ❌ blocked or not started. Each line says who or what it waits for.
> Commands are in `NAMECHEAP_DEPLOYMENT.md` (§ numbers below) and `BACKUP_RECOVERY.md`.

## 1. Server and network

| # | Item | Status |
|---|---|---|
| 1.1 | VPS access given; `vps-inspect.sh` output reviewed; sizing chosen (§1) | ❌ waits for the owner (VPS access) |
| 1.2 | Server hardened: SSH keys only, UFW 22/80/443, unattended upgrades (§2) | ❌ after 1.1 |
| 1.3 | Env files in `/etc/tolbazar/` (mode 600), every `CHANGE_ME` replaced, different secrets and subnets for prod and staging (§3) | ❌ after 1.1 |
| 1.4 | DNS records for `api`, `vendor`, `admin` and staging names; Let's Encrypt certificates; renewal timer (§4) | ❌ after 1.1 |
| 1.5 | Apex and `www` moved from the Netlify page to the VPS (§4.2) | ❌ last step, on launch day |
| 1.6 | Edge smoke tests pass against the VPS with `INSECURE=0` (§4.5) | ❌ after 1.4 |

## 2. Data safety

| # | Item | Status |
|---|---|---|
| 2.1 | Off-site backup storage chosen, `backup-<env>.env` written, timer running every 6 h | ❌ waits for the owner (storage account) |
| 2.2 | Restore drill on the real server passed and recorded (`BACKUP_RECOVERY.md`) | ❌ after 2.1 (restore test passed locally and in CI) |
| 2.3 | The `storage` volume (product photos, vendor verification documents) is backed up and restored in the drill | 🟡 built: `pg-backup.sh` archives it (encrypted) and the restore drill checks it; tested locally and in CI. Runs on the VPS with 2.1 |
| 2.4 | Backup dead-man's switch (`HEALTHCHECK_URL`) alerts someone | ❌ after 2.1 |

## 3. Application

| # | Item | Status |
|---|---|---|
| 3.1 | Images built and checked in CI and pushed to GHCR for the release commit (`images` workflow) | ✅ PR #7 merged to `main` on 2026-12-22 (merge commit `6f62c7c`); the `images` run on `main` passed its build, checks, throwaway deploy and smoke checks and pushed the five images to GHCR, tagged with that commit |
| 3.2 | Staging deployed with `deploy.sh staging <sha>`; `infra/tests/app-smoke.sh` passes against it (`ENVIRONMENT=staging`) | ❌ after 1.3 (the smoke test passes locally and in CI against a production-mode stack behind the edge) |
| 3.3 | Production deployed with `deploy.sh prod <sha>` (backup taken by the script); `infra/tests/app-smoke.sh` passes with `INSECURE=0` | ❌ after 2.2 and 3.2 |
| 3.4 | Rollback rehearsed on staging (`deploy.sh staging --rollback`) | ❌ after 3.2 (tested locally) |
| 3.5 | SMS provider chosen and its driver built; production refuses the log driver, so no customer can sign in without it | ❌ waits for the owner (provider and contract) |
| 3.6 | First super admin created (`identity:create-admin`), authenticator set up | ❌ after 3.3 |
| 3.7 | Business rules entered by staff in the admin site, not in code: commission rules, delivery fee rules and zones, Stars rules and rewards, categories | ❌ after 3.6 (owner / operations) |
| 3.8 | Search: Meilisearch with a limited key and `search:reindex`, or `SEARCH_DRIVER=database` on a small VPS (§9) | ❌ after 1.1 (sizing) |

## 4. Monitoring

| # | Item | Status |
|---|---|---|
| 4.1 | External uptime monitor on `https://api.tolbazar.com/api/v1/health` and the three sites | ❌ after 3.3 (the health endpoint exists) |
| 4.2 | Alerts for disk space, memory, containers, API health, failed jobs, stuck queues and outbox, backup age, certificates | 🟡 built: `monitor.sh` + `tolbazar-monitor@<env>.timer`, tested locally (healthy run, and a stopped scheduler, a failed job and a stuck outbox event reported to the alert URL) and run in CI. Needs `MONITOR_URL` (an alerting account chosen by the owner) on the VPS |
| 4.3 | Error reporting and log retention | ❌ waits for the owner: a provider would receive request data. Until then logs stay on the VPS (20 MB × 5 per container) |

## 5. Security and quality

| # | Item | Status |
|---|---|---|
| 5.1 | ZAP baseline scans of the three sites pass in CI | ✅ all three pass in CI (PR #7, 2026-12-20) |
| 5.2 | Load test rerun on staging against the agreed p95 targets (search 300 ms, checkout 800 ms, bidding 300 ms) | ❌ after 3.2 (passed on a CI runner, not the VPS) |
| 5.3 | HSTS raised to one year after a few weeks of HTTPS on every name (§4) | ❌ after launch |
| 5.4 | Owner decisions still open: CSP `'unsafe-inline'` for scripts (Next.js bootstrap), `/me` showing `has_password` | 🟡 waits for the owner |
| 5.5 | Native-speaker review of Pashto and Dari text | 🟡 ready to start: `TRANSLATION_REVIEW.md` (export every ps / fa text of the websites, apps and API to a spreadsheet, reviewers fill a corrections column, a script applies it and refuses broken placeholders). Waits for reviewers |

## 6. Apps

| # | Item | Status |
|---|---|---|
| 6.1 | Play Store / App Store listings, signing keys, developer accounts (Apple eligibility for an Afghanistan-based business) | ❌ waits for the owner |
| 6.2 | Vendor Flutter app | ❌ after the pilot (owner decision 2026-12-13) |

## Sign-off

| Role | Name | Date | Signature |
|---|---|---|---|
| Owner | | | |
