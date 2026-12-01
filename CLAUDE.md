# CLAUDE.md — Working rules for this repository

TolBazar (ټول بازار) is a B2C + C2C marketplace for Afghanistan. **Read `DEVELOPMENT_STATUS.md` first** to know the current phase and what is approved.

## Non-negotiables
1. **Stack is fixed:** Laravel (PHP 8.3) API, PostgreSQL 16, Redis, Next.js + TypeScript + Tailwind (3 web apps), Flutter (3 apps), Docker Compose on a Namecheap VPS. Do not introduce NestJS, Medusa or any other backend framework.
2. **B2C + C2C only.** No wholesale/B2B features.
3. **Work in phase order** (`DEVELOPMENT_ROADMAP.md`). Never start the next major phase without explicit owner approval recorded in `DEVELOPMENT_STATUS.md`.
4. **Backend and DB before dependent frontend.**
5. **Never hardcode** commission rates, Stars rules or delivery fees. They come from `commission_rules`, `star_rules` and `delivery_fee_rules` / `vendor_delivery_settings`.
6. **Stars (loyalty points) ≠ star ratings (feedback).** Separate modules, tables, UI components and wording. No code dependency between them.
7. **Platform drivers (`drivers`) ≠ vendor drivers (`vendor_drivers`).** Never merge them.
8. **No cross-vendor data access.** Every vendor query is business-scoped; cross-tenant returns 404. Write a test for each new vendor endpoint.
9. **Money** = `BIGINT` minor units + currency; use `brick/money`, never floats. Ledger is append-only; corrections are reversal entries.
10. **No fake functionality in production.** Stubs and fakes are allowed only behind a dev/test driver and must be labelled.
11. **No secrets in git.** `.env` stays local; use `.env.example`.
12. **No destructive production commands** without owner approval and a verified backup.
13. **Never claim tests passed without running them.** Report actual output.
14. Inspect before changing; don't delete working code without approval.

## Conventions
- Public IDs are UUIDv7; internal BIGINT ids are never exposed.
- API under `/api/v1`, RFC 9457 errors with stable `code`s, `Idempotency-Key` on money, bid and redemption endpoints.
- Laravel modules live in `backend/app/Modules/<Module>`. Cross-module access goes only via `Contracts/` or events (outbox). Pest arch tests enforce this.
- UI uses tokens from `design/tokens.json` only. Use logical CSS properties (`ms-`/`me-`), never `ml-`/`mr-`. Arabic-script line-height is 1.7.
- Locales: `ps-AF` (default), `fa-AF`, `en`. No hardcoded user-facing strings.
- Times are stored UTC and displayed in Asia/Kabul (Solar Hijri for ps/fa).

## After every significant change
- Run the relevant tests (backend: `php artisan test`; web: `pnpm test`; mobile: `flutter test`; schema design: `docs/schema/validate_core.sh`).
- Update `DEVELOPMENT_STATUS.md` and `CHANGELOG.md`, plus any affected design doc.

## Git
- Development branch: `claude/tolbazar-marketplace-dev-lon4b3`. The repository uses **SHA-256** object format; clone with a git ≥ 2.42.
