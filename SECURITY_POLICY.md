# TolBazar — Security Policy & Architecture

> Phase 1 design. Controls listed here become acceptance criteria for each phase. Status of each control is tracked in `DEVELOPMENT_STATUS.md`.

## 1. Reporting a vulnerability

Send reports privately to the project owner (security contact to be set up before launch, e.g. `security@tolbazar.com`). Do not open public GitHub issues for vulnerabilities.

## 2. Threat model (top risks)

| Threat | Asset | Primary controls |
|---|---|---|
| OTP abuse (SMS pumping, brute force) | accounts, SMS budget | per-phone/IP/device rate limits, 5-attempt lockout, 5-min TTL, hashed codes, CAPTCHA after threshold, prefix allow-list (+93 only at launch) |
| Account takeover | customer, vendor, admin | device-bound tokens, admin TOTP, re-auth for sensitive actions (payout details, phone change), new-device notifications |
| Cross-vendor data access (IDOR) | vendor orders, customers' PII | tenant global scopes + policies + composite FKs; UUIDs; 404 on cross-tenant; automated tests per endpoint |
| Courier misuse of customer data | addresses, phones | address revealed only after accept, only during active job; phone masking; data access logged |
| Auction manipulation | fairness, money | row lock, DB-clock closure, no self-bid trigger, bid immutability, shill-bidding detection (linked device/phone/IP heuristics), seller verification |
| Stars fraud | promo budget | idempotency, caps, pending period, referral device checks, maker-checker admin adjustments, freeze |
| Rating fraud | reputation | rating only from real completed transactions, unique per context, velocity and linked-account detection, moderation |
| Financial tampering | ledger | append-only triggers, balanced-entry trigger, reversal-only corrections, four-eyes approvals, daily reconciliation |
| Payment webhook forgery | orders | HMAC/signature verification, provider IP allow-list where offered, event-id dedup, amount re-verification with provider |
| Malicious uploads | servers, users | MIME sniffing + extension allow-list, size limits, re-encode images (strips EXIF/GPS), private bucket for documents, no execution path on storage |
| Secrets leakage | infrastructure | `.env` never committed; secrets in server env / Docker secrets; gitleaks in CI |
| Infrastructure compromise | everything | SSH keys only, no root login, UFW, fail2ban, DB/Redis on private network, automatic security updates, least-privilege DB roles |

## 3. Controls

### 3.1 Authentication
- Customers: phone + OTP. Optional password later.
- Vendor owner/manager: OTP, plus password for web dashboard.
- Admin: password (argon2id) + **TOTP mandatory**. Optional IP allow-list on `admin.tolbazar.com`.
- Tokens: Sanctum personal access tokens with abilities, revocable per device. The web BFF keeps them in `HttpOnly; Secure; SameSite=Lax` cookies.
- Session idle timeout: admin 30 min; vendor web 12 h.

### 3.2 Authorization
- RBAC with business-scoped roles. Policies are on every route, and a CI check fails if a controller method lacks authorization.
- Default deny. Least privilege for admin sub-roles (ops, finance, support, moderator).
- **Four-eyes** on: vendor payouts, driver payouts above a threshold, manual Stars adjustments, refunds above a threshold, commission rule changes.

### 3.3 Data protection
- TLS 1.2+ everywhere and HSTS on all subdomains (after the domain is stable).
- Field encryption (Laravel encrypted casts, app key rotation plan) for: national ID numbers, tax numbers, payout account details, TOTP secrets.
- Documents live in a private bucket, served by signed URLs that expire in 5 minutes, after a policy check.
- PII is redacted in logs, audit diffs and payment request/response logs.
- Backups are encrypted (see `BACKUP_RECOVERY.md` in Phase 2).

### 3.4 Application security
- Eloquent / query bindings only. Raw SQL must use bindings and is reviewed.
- Output encoding is React's default. `dangerouslySetInnerHTML` is banned by lint. CSP on the Next.js apps: `default-src 'self'`, no plugins, no framing, no other origins; scripts still allow `'unsafe-inline'` for Next's inline bootstrap, because nonces force every page to render per request (losing prerendered pages on 3G). Moving to nonces or hashes is an open item (ZAP warning 10055).
- CSRF: BFF mutating routes check `Origin` plus SameSite cookies. The API itself is token-based (no cookies).
- Rate limiting at Nginx (per IP) and Laravel (per user/route).
- Security headers: CSP, HSTS, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, `frame-ancestors 'none'`, `Cross-Origin-Opener-Policy` and `Cross-Origin-Resource-Policy` (`same-origin`). Checked on every run by the websites' `security-headers` browser tests and by the ZAP baseline scan.
- Mass-assignment protection: FormRequest DTOs only, never `$request->all()`.

### 3.5 Integrity of money, bids, Stars, ratings
These are enforced at **database level**, as validated in `docs/schema/validate_core.sh`:
- balanced and immutable ledger
- immutable bids and no self-bid
- idempotent Stars ledger with no negative wallet
- unique ratings
- impossible cross-vendor courier assignment

### 3.6 Mobile
- Tokens are kept in Keystore/Keychain (flutter_secure_storage). Release builds use certificate pinning, with a backup pin.
- Code obfuscation (`--obfuscate --split-debug-info`), and root/jailbreak signals for the driver app (log only; no blocking at launch).
- Minimum-version enforcement via `426`.

### 3.7 Supply chain & CI
- Lockfiles are committed: `composer.lock`, `pnpm-lock.yaml`, `pubspec.lock`.
- `composer audit`, `pnpm audit`, Dependabot, gitleaks and Trivy (container images) run on every PR.
- Branch protection on `main`: PR plus green CI required.

### 3.8 Logging & monitoring
- `audit_logs` record every admin action, every finance or Stars mutation, and every role change.
- Alerts fire on:
  - OTP request spikes
  - repeated failed logins
  - unusual payout requests
  - ledger reconciliation mismatch
  - 5xx rate
  - queue backlog

### 3.9 Privacy
- Collect only what's needed. Gender and birth year are optional.
- Account deletion flow: anonymize PII and keep financial records (retention in `DATABASE_SCHEMA.md` §15).
- Driver live location is shown to the customer only during an active delivery.

## 4. Operational rules
- No destructive production command (migrations that drop data, `DELETE` without `WHERE`, restores) runs without explicit owner approval **and** a verified fresh backup.
- Production database access goes through a bastion/SSH tunnel only. There is no public port for PostgreSQL or Redis.
- Credentials are rotated when staff leave and at least annually.
