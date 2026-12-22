# TolBazar — Testing Strategy

> Written in Phase 3. Each later phase extends it. Rule: **never claim a test passed without running it, and report the real output** (CLAUDE.md rule 13).

## 1. Layers

| Layer | Tool | Where | What it proves |
|---|---|---|---|
| Schema invariants | psql harness | `docs/schema/validate_core.sh` | The database itself enforces money, stock, auction, Stars and isolation rules (54 checks) |
| Backend unit | Pest | `backend/tests/Unit` | Pure logic: phone normalization, locale negotiation, driver guards |
| Search engine | Pest against a **real Meilisearch** when `MEILISEARCH_TEST_HOST` is set (CI starts one); otherwise skipped. Other search tests use the test-only array driver, faked HTTP or the PostgreSQL fallback | `backend/tests/Feature/Search` | Index settings, rebuild + swap, typo tolerance, filters and sorting work on the real engine |
| Backend feature / API | Pest + Laravel HTTP testing on **real PostgreSQL 16 + PostGIS** (never SQLite) | `backend/tests/Feature` | Endpoints end-to-end through middleware, policies, DB constraints and triggers |
| Architecture | Pest `arch()` + boundary scanner | `backend/tests/Arch` | Modules only touch each other via `Contracts/`/`Events/`; no debug calls; no `env()` outside config |
| Concurrency | Pest with `pcntl_fork`: two real processes and DB connections; truncates its own data (only on a `*_test` database) | `backend/tests/Concurrency` | Row locks prevent oversell under real parallel requests |
| Infrastructure | bash smoke tests | `infra/tests/edge-smoke.sh` | Edge Nginx routing, TLS, headers, staging protection, rate limits |
| Web apps | Vitest + Playwright | `web/` (from Phase 6) | Components, BFF auth, critical journeys in all 3 locales incl. RTL |
| Mobile | `flutter test` + integration tests | `mobile/` (from Phase 6) | Widgets, offline queue, driver flows |
| Load | k6 | `loadtest/` (`.github/workflows/loadtest.yml`) | How many search, checkout and bidding flows per second the API serves within the p95 targets; report per run (see §6) |
| Security scan | OWASP ZAP baseline (passive) | `security/zap/` (`.github/workflows/zap.yml`) | The customer site and the admin sign-in keep their security headers and cookie flags; no error or version disclosure (see §6) |

## 2. Rules for every new backend endpoint
1. **401** without a token, and **403 `TOKEN_ABILITY_MISSING`** with a token from the wrong app.
2. **404** (not 403) when the resource belongs to another user or, from Phase 4, another business (CLAUDE.md rule 8). The test creates two tenants and tries every verb across them.
3. Validation failures assert the **stable error code**, not the message text.
4. Money, bid and redemption endpoints test **Idempotency-Key replay** and **concurrency** (parallel requests → one effect).
5. State changes that other modules react to assert the **outbox row**; consumers are tested for **re-delivery** (exactly-once effect).
6. Security-relevant actions assert the **audit row**.
7. No internal ids or secrets in responses.

## 3. Acceptance scenarios
The 22 mandatory scenarios are mapped to phases in `DEVELOPMENT_ROADMAP.md`. Status:

Each scenario's backend test is tagged with a Pest group, `->group('scenario-N')` (scenario 22 covers the
authorization and cross-business 404 tests of every module). `backend/scripts/scenarios.sh [report.md]` runs the 22
groups one by one and fails if a group has no tests, or any test fails or is skipped; it writes a markdown table
(default `backend/storage/logs/scenarios.md`). CI runs it after the full suite, adds the table to the job summary and
keeps it as the `scenario-report` artifact for 90 days. When you add a test that proves a scenario, tag it.

| Scenario | Phase | Test |
|---|---|---|
| 1. Register + verify phone | 3 | `tests/Feature/Identity/OtpRegistrationTest.php` ✅ |
| 22. Unauthorized access blocked (identity endpoints) | 3 | `tests/Feature/Identity/AuthorizationTest.php` ✅. Extended in every later phase for its own endpoints |
| 2. Vendor registers and is approved | 4 | `tests/Feature/Vendor/VendorOnboardingTest.php` ✅ |
| 3. Vendor creates store | 4 | `tests/Feature/Vendor/StoreTest.php` ✅ |
| 22. Unauthorized access blocked (vendor endpoints) | 4 | `tests/Feature/Vendor/TenantIsolationTest.php` ✅: all 21 business-scoped routes return 404 to another vendor; DB-level composite-FK check |
| 4. Vendor adds product | 5 | `tests/Feature/Catalog/ProductTest.php` ✅ (create → photo → submit → approve → offer + stock → found in search) |
| Stock invariants (Phase 5 exit) | 5 | `tests/Feature/Inventory/StockInvariantTest.php` ✅: DB-level refusals + 300-step randomized sequence |
| 22. Unauthorized access blocked (catalog, stock, discounts) | 5 | `tests/Feature/Catalog/CatalogTenantIsolationTest.php` ✅: all 26 new vendor routes return 404 across businesses |
| 5. Customer buys from three vendors | 7 | `tests/Feature/Orders/MultiVendorOrderTest.php` ✅ |
| Last stock unit under concurrency (Phase 7 exit) | 7 | `tests/Concurrency/LastStockUnitTest.php` ✅ |
| 22. Unauthorized access blocked (orders) | 7 | `tests/Feature/Orders/OrderLifecycleTest.php` ✅ |
| 6. Each vendor uses a different fulfilment method | 8 | `tests/Feature/Delivery/DeliveryScenariosTest.php` ✅ |
| 7. Independent driver receives eligible job | 8 | `tests/Feature/Delivery/DeliveryScenariosTest.php` ✅ |
| 8. Vendor driver cannot access another vendor's orders | 8 | `tests/Feature/Delivery/DeliveryTenantIsolationTest.php` ✅ (API + database) |
| 9. Customer pickup completes | 8 | `tests/Feature/Delivery/DeliveryScenariosTest.php` ✅ |
| Two drivers accept the same job (Phase 8) | 8 | `tests/Concurrency/OfferAcceptRaceTest.php` ✅ |
| 20. Financial records balanced | 9 | `tests/Feature/Finance/FinanceTest.php` ✅ (every posting from delivery to payouts; trial balance 0; reconciliation; the database refuses changed, deleted and unbalanced entries) |
| 21. Refunds and reversals auditable | 9 | `tests/Feature/Finance/FinanceTest.php` ✅ (two-admin refund approval, cash paid back, reversal once only, audit records) |
| 22. Unauthorized access blocked (finance) | 9 | `tests/Feature/Finance/FinanceTest.php` ✅: admin permissions, vendor finance routes 404 across businesses, role checks |
| 10. Customer creates auction | 10 | `tests/Feature/Auctions/AuctionTest.php` ✅ (profile → draft → photo → submit → moderation → live; drafts and rejected auctions 404) |
| 11. Another customer places valid bid | 10 | `tests/Feature/Auctions/AuctionTest.php` ✅ (minimum, increment, self-bid, ceiling, already leading, idempotent replay, masked history) |
| 12. Concurrent bids handled safely | 10 | `tests/Concurrency/ConcurrentBidTest.php` ✅ (two processes bid the same amount; one accepted, the other `BID_BELOW_MINIMUM` after waiting on the row lock) |
| 13. Auction closes, winner correct | 10 | `tests/Feature/Auctions/AuctionTest.php` ✅ (won / below reserve / no bids, rerun is a no-op, anti-sniping extension and limit) |
| 22. Unauthorized access blocked (auctions) | 10 | `tests/Feature/Auctions/AuctionTest.php` ✅: other sellers' auctions and other people's transactions 404, moderation and finance permissions |
| 14. Stars earned after eligible purchase | 11 | `tests/Feature/Stars/StarsTest.php` ✅ (only by approved rules, only at completion, minimum amount, first order, pending then released, expiry) |
| 15. Admin awards stars | 11 | `tests/Feature/Stars/StarsTest.php` ✅ (maker-checker, deduction above the balance refused, notes, audit, permissions) |
| 16. Duplicate events → no duplicate stars | 11 | `tests/Feature/Stars/StarsTest.php` ✅ (the completion event delivered again and handled directly; the database refuses a repeated key and any edit or delete) |
| 17. Customer redeems reward | 11 | `tests/Feature/Stars/StarsTest.php` ✅ (idempotent redemption, coupon at checkout, minimum order, used once, split across stores, returned on cancellation, expiry, finance entry, trial balance 0) and `tests/Concurrency/ConcurrentRedemptionTest.php` ✅ (two processes, Stars for one reward: one coupon); website `web/apps/customer/e2e/stars.spec.ts` ✅ (redeem, then use the coupon at checkout; Dari at 320 px); app `mobile/apps/customer/test/stars_test.dart` ✅ (same key on a retry, refusal, coupon at checkout and its issue) |
| 18. Customer rates vendor | 12 | `tests/Feature/Ratings/RatingsTest.php` ✅ (only after completion and within the window, once, edit window, contact details refused, public view without phones, aggregates; held for moderation: new account with a comment, velocity, praise from a linked account; own store refused; reports, moderation log, replies scoped to the business); screens: `web/apps/customer/e2e/ratings.spec.ts`, `mobile/apps/customer/test/ratings_test.dart` |
| 19. Customer separately rates driver | 12 | `tests/Feature/Ratings/RatingsTest.php` ✅ (TolBazar driver after delivery, separate from the store rating, driver-only categories enforced by the database, driver summary; a store's own driver rated as a vendor driver) |
| Verticals (Phase 12) | 12 | `tests/Feature/Verticals/VerticalsTest.php` ✅ (details per vertical, cross-business 404s, enquiry-only cart refusal and contact, filters on two engines, VIN privacy, database guards); screens: `web/apps/customer/e2e/verticals.spec.ts`, `mobile/apps/customer/test/verticals_test.dart` |

Time in tests: auctions, commission rules and Stars decide due dates with the database clock (`clock_timestamp()`),
which Laravel's `travel()` does not move. Their tests age the rows instead (for Stars, `starsAge()` in
`tests/Feature/Stars/StarsTest.php`, which briefly lifts the append-only guard on `star_transactions` inside the test
transaction). Order completion still uses the application clock, so those tests use `travel()`.

## 4. Running tests

```bash
infra/scripts/stack.sh dev up -d --wait          # PostgreSQL :5433, Redis :6380
# one-time: create the test database with extensions (as postgres superuser)
docker exec tolbazar-dev-postgres-1 psql -U postgres -c "CREATE DATABASE tolbazar_test OWNER tolbazar_owner"
docker exec tolbazar-dev-postgres-1 psql -U postgres -d tolbazar_test -c "CREATE EXTENSION postgis; CREATE EXTENSION citext; CREATE EXTENSION pgcrypto; CREATE EXTENSION btree_gist"
cd backend && php artisan test                    # Unit, Feature, Arch and Concurrency suites; or --filter=Otp
vendor/bin/pint --test                            # code style
scripts/scenarios.sh                              # the 22 mandatory scenarios, one group each; report in storage/logs/scenarios.md
php artisan test --group=scenario-12              # a single scenario
php artisan scramble:export                       # regenerate openapi/openapi.json after API changes
```

CI (`.github/workflows/backend.yml`) runs the same on every PR that touches `backend/`.

### Web (Phase 6, `web/`)
```bash
cd web && pnpm install
pnpm -r test        # tokens (drift + WCAG contrast), i18n, api-client (contract vs recorded fixtures + OpenAPI types), ui (components, logical-properties lint, ؋ glyph coverage), customer app units
pnpm -r typecheck
cd apps/customer
pnpm e2e --trace off   # Playwright, Pixel 7: per-locale dir/lang, no horizontal overflow, Arabic-script line-height 1.7,
                       # fonts loaded, visual baselines (home, product × ps/fa/en), guest cart, OTP sign-in + cart merge,
                       # wishlist, sign-out, BFF cross-origin refusal, tokens never visible to JS,
                       # checkout (Phase 7): guest redirect; two stores, new address with geolocation, delivery fee,
                       # method switch, place order, pickup code, cancel one store's part, orders list,
                       # auctions (Phase 10): guest browsing in Pashto sent to sign in to bid; bid, lead, history,
                       # My bids, watch (scenario 11); seller profile, draft, photo, send for review (scenario 10)
```
Admin site (Phase 13):
```bash
cd web/apps/admin
pnpm test                 # session cookie, proxy, navigation per permission, area registry and create forms vs OpenAPI spec (paths, methods, body fields) and recorded responses, money/percent/Kabul-time parsing, wording
e2e/backend.sh &          # fresh *_e2e database + DemoCatalogSeeder + DemoStaffSeeder, API on :8002 (PostgreSQL search; no Meilisearch needed)
pnpm e2e --trace off      # desktop + Pixel 7: sign-in with TOTP, role-based navigation, an approval, a suspension, audit log and CSV,
                          # a document reviewed, zone / fee rule / category / commission rule forms, a Stars wallet frozen, ps/fa RTL
```
The admin browser tests change data (an approval, a suspension) and use each account's TOTP window once, so restart `e2e/backend.sh` before each run.

`pnpm e2e` starts its own API through `e2e/backend.sh`, which **refuses any database whose name does not end in `_e2e`**, runs `migrate:fresh` plus the labelled `DemoCatalogSeeder` (DEMO DATA, refuses production) and serves on :8001 with the log SMS driver.

**Visual baselines are rendered in CI.** Text anti-aliasing differs between machines (CPU-specific rendering paths, even with the same Chromium build), so a baseline made on a laptop fails on GitHub's runners. To refresh them, run the `web` workflow manually on the branch (Actions → web → Run workflow, "update snapshots"): its `snapshots` job re-renders them on a runner and commits them. Locally, `pnpm e2e` skips the pixel comparison; `E2E_VISUAL=1 pnpm e2e` compares against the CI baselines. A failed visual test in CI prints where the pixels changed and the page snapshot in the job log (`e2e/diff-report.mjs`).

### Mobile (Phase 6, `mobile/`)
```bash
(cd mobile/packages/ui && flutter analyze && flutter test)      # theme, RTL mirroring, Solar Hijri vs ICU, AFN vs the website, conventions
(cd mobile/apps/customer && flutter analyze && flutter test)    # widget tests of the whole app in ps/fa/en
```
The customer app's tests run the real app against a fake API serving the responses recorded from the real backend (`web/packages/api-client/fixtures`), at 412 and 320 px wide, failing on any overflow. Checkout and order tests (`test/checkout_test.dart`) check the requests the app sends (address, per-store method, `Idempotency-Key: checkout-<quote_id>`, cancel reason, return reason) and use a fake device location (`test/support/harness.dart`), so no platform plugin runs in tests. Auction tests (`test/auction_test.dart`) pin the countdown clock to the recorded responses' time and check the bid body, that a retried bid keeps the same `Idempotency-Key`, the dispute body and the handover method. The home-page visual baselines mask auction countdowns and photos. CI (`.github/workflows/mobile.yml`) also checks the generated tokens and ARB files and builds a debug APK.

**Lighthouse (Phase 6 exit criterion)**: `pnpm lighthouse` against a running production build (`BASE_URL`, `API_URL`), mobile, 3G (300 ms RTT, 700 kbps, 4× CPU), median of 3 runs, fails below 85 on `/ps` and a product page. It uses DevTools (per-request) throttling. Lighthouse's default simulated mode mis-estimates an image LCP against a local server, where every request finishes before first paint (product page: simulated LCP 5.0 s vs 2.4 s measured). `LH_THROTTLING=simulate` shows that number for comparison.

## 5. Test-only code
Fakes are allowed only behind a dev/test driver and must be labelled (CLAUDE.md rule 10). Current ones:
- `DemoStaffSeeder` (DEMO DATA): staff accounts with a public password and TOTP secret, and one pending business with a one-page DEMO licence, for the admin browser tests; refuses production (tested).
- `LoadTestSeeder` (LOAD TEST DATA): load-test customers with tokens, stock and the demo catalogue; runs only on a `*_e2e` or `*_load` database and never in production (tested). The token file it writes is deleted by `loadtest/run.sh` when the run ends.
- the `array` SMS driver (tests) and the `log` SMS driver (local dev). Both **throw on boot when `APP_ENV=production`**, which is covered by a test.
- `UserFactory` and the `makeBusiness()` / `addMember()` helpers in `tests/Pest.php` (tests only).
- File uploads in tests use real temporary files (`realUpload()`), because `UploadedFile::fake()` reports a MIME type based on the file name and would hide content-sniffing bugs.

## 6. Load test and security scan (Phase 14)

**Load test.** `loadtest/run.sh` (details in `loadtest/README.md`) seeds a fresh `*_load` database with
`LoadTestSeeder`, starts the API and runs k6 against it: search plus a product page, checkout (cart, quote,
cash-on-delivery order with pickup) and bidding, each at rising fixed arrival rates. `report.md` gives the
highest rate per flow that stays within the p95 target with under 1% unexpected responses. CI runs it on
changes to `loadtest/` and on every push to `main`. **The numbers describe the CI runner, not the VPS**: the
production php-fpm and nginx containers come in Phase 15, and the test must be repeated against staging
before go-live. The p95 targets (search and bidding 300 ms, checkout 800 ms) were agreed with the owner on 2026-12-13.

**ZAP baseline.** `.github/workflows/zap.yml` builds both websites against the demo-catalogue API and runs ZAP's
passive baseline on the customer site and the admin sign-in page. Rules marked FAIL in
`security/zap/rules.tsv` (security headers, cookie flags, error and version disclosure, other-origin scripts)
fail the job; everything else is listed in the job summary and the `zap-report` artifact. HSTS is ignored
there because the scan runs over plain http; the edge nginx sets it.
