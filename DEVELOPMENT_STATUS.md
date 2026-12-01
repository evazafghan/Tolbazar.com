# TolBazar — Development Status

**Last updated:** 2026-12-01
**Current phase:** Phase 1, Architecture & Planning: **COMPLETE, awaiting project-owner approval**
**Next phase:** Phase 2, Namecheap VPS & Infrastructure: **NOT STARTED** (blocked on access, see below)

---

## 1. What actually exists

| Item | Status |
|---|---|
| Design documents (10 required + design system + changelog) | ✅ written |
| Reference DDL for integrity-critical tables | ✅ written and **executed** on PostgreSQL 16.15 |
| Schema validation harness | ✅ 54/54 checks pass (see §4) |
| Brand references stored in repo | ✅ `docs/brand/references/` |
| Laravel backend | ❌ not started (Phase 3) |
| Next.js apps | ❌ not started (Phase 6 / 13) |
| Flutter apps | ❌ not started (Phase 6 / 8) |
| VPS, Docker, DNS, TLS, backups | ❌ not started (Phase 2) |
| Any deployment | ❌ none |

## 2. Environment inspection (Phase 1, step 1)

| Check | Finding |
|---|---|
| Repository | `evazafghan/Tolbazar.com`: one commit ("Initial commit") with a title-only `README.md` and an MIT `LICENSE`. No source code. The repository uses **SHA-256** git object format. The initially provisioned local clone was SHA-1 and couldn't fetch, so it was re-cloned in the correct format. |
| Dev tools available in the build container | PHP 8.3.6 (pdo_pgsql, redis, intl, gd, sodium), Composer, Node 22.23, pnpm 10.28, Docker 29.9, PostgreSQL 16.15, Redis 7.0 |
| Missing tools | **Flutter / Dart SDK** (to install in Phase 6) |
| Namecheap VPS | **No access provided.** Specs (OS, CPU, RAM, disk, bandwidth, root SSH, open ports, existing services) are **unknown**, and none are assumed. |
| DNS / domain | Couldn't resolve from the build container (outbound policy blocks the domain). The owner's screenshot shows tolbazar.com currently serves a **"Coming soon" page hosted on Netlify** ("Powered by Netlify" badge). So DNS presently points to Netlify, and a cut-over plan is needed in Phase 2. |
| Branding assets supplied | (1) teal pattern background, (2) mobile dashboard layout reference (a telecom agent app; structure only), (3) screenshot of current tolbazar.com. **No logo vector/PNG file supplied.** |

## 3. Phase 1 completion report

### Files created
`SYSTEM_ARCHITECTURE.md`, `DATABASE_ERD.md`, `DATABASE_SCHEMA.md`, `API_DOCUMENTATION.md`, `MODULE_DEPENDENCIES.md`, `DEVELOPMENT_ROADMAP.md`, `SECURITY_POLICY.md`, `DEVELOPMENT_STATUS.md`, `CLAUDE.md`, `README.md` (replaced the one-line placeholder), `CHANGELOG.md`, `docs/DESIGN_SYSTEM.md`, `design/tokens.json`, `docs/schema/reference_core.sql`, `docs/schema/validate_core.sh`, `docs/brand/references/*` (3 images).

### Key architecture decisions
1. Laravel **modular monolith** with module boundaries enforced by architecture tests; **transactional outbox** for cross-module events.
2. **Monorepo**: `backend/`, `web/` (3 Next.js apps + shared packages), `mobile/` (3 Flutter apps + shared packages), `design/`, `infra/`.
3. **Money as BIGINT minor units**; **double-entry ledger** with DB-enforced balance and immutability.
4. **Fulfillment chosen per vendor sub-order**, so one checkout supports platform delivery, vendor delivery and pickup at once.
5. **Separate `drivers` and `vendor_drivers`**. Cross-vendor assignment is blocked by a composite foreign key plus a trigger.
6. **Auctions:** row lock per auction, DB-clock closure, anti-sniping, immutable bids, DB-level self-bid block.
7. **Stars:** append-only ledger + FIFO lots for expiry + unique idempotency key + maker-checker admin adjustments.
8. **Ratings** are a fully separate module; one rating per subject per real transaction.
9. **BFF auth** for Next.js (tokens never reach browser JS); Bearer tokens for Flutter.
10. **OpenStreetMap-first** maps; landmark-based addresses; Solar Hijri dates.
11. **PostGIS** for zones and driver proximity; Redis GEO for live positions.

### Database design
About 110 tables across 14 domains (112 counted in the dictionary) (see `DATABASE_SCHEMA.md`). There are **14 proposed consolidations or additions** versus the requested table list (§1 of that file), e.g. merging `product_reviews` into `ratings`, `wallets` into the ledger, and `auction_winners` into `auction_transactions`. These **need owner confirmation**.

## 4. Acceptance test results (Phase 1)

Phase 1 produces designs, not features, so the acceptance check is: *can the database actually enforce the invariants the design promises?*

Command: `su postgres -c "bash docs/schema/validate_core.sh"`
Result on PostgreSQL 16.15: **54 passed, 0 failed**.

The first run showed 49/53. All 4 failures were bugs in the test harness, not the schema: failed inserts consume identity values, so hardcoded ids were wrong, and one check read a pre-statement snapshot. These were fixed and the whole suite re-run.

| Area | Verified |
|---|---|
| Finance | balanced entry posts; unbalanced, single-line and two-sided lines rejected; UPDATE/DELETE on posted ledger rejected; duplicate settlement rejected; reversal posts; trial balance = 0 |
| Inventory / orders | over-reservation and negative stock rejected; inconsistent order total rejected; **parent order + 3 sub-orders with 3 different fulfillment methods** stored; sub-order can't point at another business's store |
| Delivery isolation (scenario 8, DB layer) | Vendor A driver can't be assigned to a Vendor B job, even with a forged business_id; platform driver can't take a vendor job; one active assignment per job |
| Auctions (scenarios 12–13, algorithm) | self-bid, low bid, replayed bid rejected; bids immutable; **40 concurrent identical bids → exactly 1 accepted**; 40 parallel escalating bids leave consistent state (count, max, winner, strictly increasing); anti-snipe extends exactly +120 s; closure: reserve-not-met → unsold, met → won with correct winner; closure idempotent; late bid after close rejected |
| Stars (scenario 16, constraint) | duplicate event can't award twice; sign rules per type; only pending→available allowed; ledger immutable; wallet can't go negative |
| Ratings | vendor and driver rated separately for the same order; duplicate rejected; score bounded 1–5 |

**Scope note:** these tests prove the *database design*. They do not prove the application. The 22 mandatory scenarios are implemented and tested end-to-end in their phases (mapping in `DEVELOPMENT_ROADMAP.md`). The harness's `expect_fail` checks pass on *any* error; Phase 3 tests will assert specific error codes.

## 5. Technical risks

| Risk | Impact | Mitigation |
|---|---|---|
| **No verified online payment provider** for Afghanistan | Launch is COD-only; COD cash handling is heavy | COD ledger with driver cash accounts + reconciliation designed in; provider adapters added once contracted |
| **SMS OTP delivery** to Afghan carriers | Registration impossible without it | Choose and test a provider before Phase 3 completes; WhatsApp OTP as secondary if approved |
| **Single VPS capacity** unknown | Outages under load | Stateless design, measured k6 load tests, documented scale path |
| **Maps / geocoding coverage** | Poor address accuracy | Pin + landmark + phone call workflow; OSM |
| **Google services** (FCM, Play Store) availability/sanctions constraints | Push and distribution | SMS fallback for critical events; owner to confirm developer-account eligibility |
| **Apple App Store** eligibility for an Afghanistan-based business | iOS release | Owner to verify early (Phase 15 dependency) |
| Scope size (6 apps, ~110 tables) | Timeline | Strict phase gates; pilot with a minimal vendor set |
| Repo is SHA-256 git | Some older tools/CI actions mishandle SHA-256 repos | Verify GitHub Actions checkout in Phase 2/3 |

## 6. Outstanding questions for the project owner

1. **Approve Phase 1** design, including the table consolidations in `DATABASE_SCHEMA.md` §1?
2. **Namecheap VPS access:** please provide SSH access (key-based) or the VPS plan details. Also: is the domain registered at Namecheap, and can DNS be managed there?
3. **Logo:** is the infinity-style mark in the dashboard reference TolBazar's logo? Please supply the official logo files (SVG preferred). Until then the text wordmark ټول بازار is used.
4. **Proposed colours** for pending (orange #E8912D), danger (red #D64545) and the accessible grey #6E6E6E: approve or supply alternatives.
5. **Payment providers:** which mobile-money or bank gateways does TolBazar have (or plan) contracts with?
6. **SMS provider** for OTP: an existing account, or should we evaluate options?
7. **Object storage / CDN:** which S3-compatible provider, or start with VPS disk for the pilot?
8. **Pilot city:** Kabul assumed. Confirm?
9. **Default commission rates and Stars economics** (stars per AFN, star value, expiry): business decisions needed before Phases 9/11. They'll be stored as configuration, not code.
10. **License:** the repo is MIT-licensed, which allows anyone to reuse the code. Is that intended for a commercial product, or should it be proprietary ("All rights reserved")?
11. **Vendor drivers' app:** OK to use the same Driver app with a separate vendor-driver mode (strictly isolated)?
12. **Legal retention periods** for financial and KYC data under Afghan regulation: does the business have legal advice?

## 7. Recommended next steps
1. Owner reviews and approves Phase 1 (or requests changes).
2. Owner provides VPS + DNS access and answers questions 2, 3, 6 and 7.
3. Start **Phase 2**: VPS audit → hardening → Docker Compose stack → staging → off-site encrypted backups with a restore test.
4. In parallel (no dependency on VPS): select and test the SMS provider so Phase 3 OTP can be verified end-to-end.

## Approval log
| Phase | Approved by | Date |
|---|---|---|
| 1 | *pending* | none |
