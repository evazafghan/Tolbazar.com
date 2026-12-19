# TolBazar — Development Roadmap

> The 16 phases are executed **in order**. Each phase ends with a completion report and **requires project-owner approval** before the next phase starts (rule 18).
> A feature is "done" only when DB + backend + API docs + authorization + frontend integration + validation + error handling + passing automated tests + updated docs all exist.

| # | Phase | Key deliverables | Exit criteria (acceptance) | Blocked by |
|---|---|---|---|---|
| 1 | Architecture & planning | architecture, ERD, dictionary, API contract, module map, security, design system, roadmap | Docs reviewed; schema invariants validated on PostgreSQL 16 | none |
| 2 | Namecheap VPS & infrastructure | VPS audit, hardening, Docker Compose (nginx, php-fpm, pg, redis, meilisearch), TLS, DNS cut-over plan, staging, off-site encrypted backups, restore test, `NAMECHEAP_DEPLOYMENT.md`, `BACKUP_RECOVERY.md` | `https://api.tolbazar.com/health` green on staging; restore from off-site backup proven | **VPS SSH access, DNS access, off-site storage choice** |
| 3 | Backend & authentication | Laravel skeleton, module scaffolding, arch tests, OTP, Sanctum, RBAC, profiles, addresses, localization, audit, outbox, OpenAPI pipeline, CI | Scenario 1 (register + verify phone); scenario 22 (unauthorized access) for identity endpoints | SMS provider (dev uses log driver) |
| 4 | Vendor & store management | businesses, verification workflow, stores/branches, staff, hours, vendor delivery settings | Scenarios 2, 3 | none |
| 5 | Catalog & inventory | categories (13 seeds, admin-configurable), products, variants, images (WebP/AVIF), inventory, pricing, discounts, Meilisearch | Scenario 4; stock invariants tested | object storage choice |
| 6 | Customer web & mobile | design-system packages (web + Flutter), Next.js customer site, Flutter customer app, home/search/product/storefront/cart/wishlist, ps/fa/en | Lighthouse mobile perf ≥ 85 on throttled 3G profile; RTL visual tests; Flutter widget tests | Flutter SDK install; owner logo files |
| 7 | Multi-vendor orders | checkout quote, place order, sub-orders, reservations, state machines, cancellations, refunds | Scenario 5 (+ concurrency test on last stock unit) | none |
| 8 | Three-model delivery | platform drivers + driver app, vendor drivers, pickup, dispatch waves, GPS, OTP proof | Scenarios 6, 7, 8, 9 | maps provider decision |
| 9 | Payments & finance | COD flows, ledger, commission engine, settlements, payouts, reconciliation, provider adapters (only verified ones) | Scenarios 20, 21 | **contracted payment provider(s)** |
| 10 | C2C auctions | seller profiles, create/moderate, bidding, anti-sniping, closure, payment, delivery, disputes | Scenarios 10–13 | none |
| 11 | Stars & rewards | wallet, rules, campaigns, admin maker-checker, redemption → coupons, expiry, anti-fraud | Scenarios 14–17 | owner-approved reward economics |
| 12 | Ratings & verticals | vendor/driver ratings, moderation, real estate, vehicles, handicrafts | Scenarios 18, 19 | none |
| 13 | Admin dashboard & analytics | full admin app, reports, financial monitoring, operational dashboards | Every admin module usable and permission-tested | none |
| 14 | Testing & security | full regression, Playwright E2E, Flutter integration tests, OWASP ZAP baseline, k6 load tests (measured capacity), backup-recovery drill | All 22 mandatory scenarios green in CI; load-test report | none |
| 15 | Production deployment | vendor website (added 2026-12-13, owner decision; vendor Flutter app after the pilot), production config, CI/CD, monitoring/alerting, store listings (Play Store / App Store), production smoke tests | Go-live checklist signed by owner | app-store developer accounts |
| 16 | National rollout | pilot city (proposed: Kabul), vendor and driver onboarding, province-by-province activation via `provinces.is_active` | Pilot KPIs agreed with owner | business operations |

## Mandatory acceptance scenarios → phase mapping

| # | Scenario | Phase |
|---|---|---|
| 1 | Customer registers and verifies mobile | 3 |
| 2 | Vendor registers and is approved | 4 |
| 3 | Vendor creates store | 4 |
| 4 | Vendor adds product | 5 |
| 5 | Customer buys from three vendors | 7 |
| 6 | Each vendor uses a different fulfillment method | 8 |
| 7 | Independent driver receives eligible job | 8 |
| 8 | Vendor driver cannot access another vendor's orders | 8 (DB-level already validated in Phase 1) |
| 9 | Customer pickup completes | 8 |
| 10 | Customer creates auction | 10 |
| 11 | Another customer places valid bid | 10 |
| 12 | Concurrent bids handled safely | 10 (algorithm validated in Phase 1) |
| 13 | Auction closes, winner correct | 10 (algorithm validated in Phase 1) |
| 14 | Stars earned after eligible purchase | 11 |
| 15 | Admin awards stars | 11 |
| 16 | Duplicate events → no duplicate stars | 11 (constraint validated in Phase 1) |
| 17 | Customer redeems reward | 11 |
| 18 | Customer rates vendor | 12 |
| 19 | Customer separately rates driver | 12 |
| 20 | Financial records balanced | 9 (constraint validated in Phase 1) |
| 21 | Refunds and reversals auditable | 9 |
| 22 | Unauthorized users blocked | every phase |

## Documentation created per phase

| Phase | New docs |
|---|---|
| 1 | README, CLAUDE, SYSTEM_ARCHITECTURE, DATABASE_ERD, DATABASE_SCHEMA, API_DOCUMENTATION, MODULE_DEPENDENCIES, SECURITY_POLICY, DEVELOPMENT_ROADMAP, DEVELOPMENT_STATUS, CHANGELOG, docs/DESIGN_SYSTEM |
| 2 | NAMECHEAP_DEPLOYMENT, BACKUP_RECOVERY |
| 3 | TESTING_STRATEGY |
| 8 | DELIVERY_ENGINE |
| 9 | FINANCIAL_ARCHITECTURE |
| 10 | AUCTION_ENGINE |
| 11 | STARS_ENGINE |
| 12 | RATING_SYSTEM |
| 13 | ADMIN_DASHBOARD |

These engine documents are written when their phase starts, expanding the corresponding sections of `SYSTEM_ARCHITECTURE.md` §9.
