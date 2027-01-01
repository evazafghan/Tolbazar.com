# TolBazar — Development Status

**Last updated:** 2027-01-01
**Current phase:** Phase 15, Production deployment: **STARTED** 2026-12-13 (§P15).
**Phase 14:** Testing & security: **APPROVED** 2026-12-13 (§P14; owner: "Approve, start 15"); load-test targets agreed (search 300 ms, checkout 800 ms, bidding 300 ms); the backup-recovery drill moves to Phase 15, on the real server
**Phase 13:** Admin dashboard & analytics: **APPROVED** 2026-12-10 (§P13; owner: "Approved"); editing existing categories / attributes / zone areas, a zone map and journal search stay listed as not built
**Phase 12:** Ratings & verticals: **APPROVED** 2026-12-09 (§P12); classifieds, enquiry-only policy and native-speaker review stay open
**Phase 11:** Stars & rewards: **APPROVED** 2026-12-08 (§P11; PR #5); reward economics and native-speaker review stay open
**Phase 10:** C2C auctions (cash only): **APPROVED** 2026-12-08 (§P10); auction commission rate and native-speaker review stay open
**Phase 9:** Payments & finance (cash only): **APPROVED** 2026-12-07 (§P9; PR #4 merged); pilot commission rates and the refund threshold stay open
**Phase 8:** Three-model delivery: **APPROVED** 2026-12-07 (§P8), dispatch settings kept as built; pilot fees and the map tile provider still open
**Phase 7:** Multi-vendor orders: **APPROVED** 2026-12-07 (§P7; PR #3 merged), accepting 30 min to accept, 72 h return window and cash on delivery only
**Phase 6:** Customer web & mobile: **APPROVED** 2026-12-05 (§P6)
**Phase 5:** Catalog & Inventory: **APPROVED** 2026-12-03
**Phase 4:** Vendor & Store Management: **APPROVED** 2026-12-03
**Phase 3:** Backend & Authentication: **APPROVED** 2026-12-03 (real SMS delivery still blocked on the provider choice, §P3)
**Phase 2:** Namecheap VPS & Infrastructure: **PAUSED**. Server-independent work is done and tested; the owner has no VPS yet. On-server steps resume once one is purchased.
**Phase 1:** Architecture & Planning: **APPROVED** 2026-12-01

---

## 1. What actually exists

| Item | Status |
|---|---|
| Design documents (10 required + design system + changelog) | ✅ written |
| Reference DDL for integrity-critical tables | ✅ written and **executed** on PostgreSQL 16.15 |
| Schema validation harness | ✅ 54/54 checks pass (see §4) |
| Brand references stored in repo | ✅ `docs/brand/references/` |
| Laravel backend | ✅ Phase 3 kernel + identity, Phase 4 vendor + stores, Phase 5 catalog + inventory + search, Phase 6 cart and wishlist, Phase 7 checkout and orders, Phase 8 delivery, Phase 9 finance (cash only), Phase 10 auctions (cash only); **281 tests, 280 pass** (1 opt-in skip) on PostgreSQL 16 + Meilisearch 1.11 (see §P10, §P9, §P8, §P7, §P6, §P5, §P4, §P3). Not deployed |
| Next.js apps | 🟡 customer website built and tested locally (Phase 6 browse and cart, Phase 7 checkout and orders, Phase 8 delivery tracking, Phase 10 auctions: browse, bid, sell, my auctions; see §P10, §P8, §P7, §P6); admin website built and tested locally (Phase 13, §P13); vendor website not started |
| Flutter apps | 🟡 customer app (browse, cart, checkout, orders, delivery tracking, auctions: browse, bid, watch, after-sale steps), **Driver app** (Phase 8) and design-system package built and tested (see §P8, §P7, §P6); vendor app **not built** (no phase delivered it; see §P15). No store build yet (no signing keys) |
| Infrastructure-as-code (Compose stack, edge Nginx, hardening, TLS, backups, CI) | ✅ written and **tested locally** (Phase 2, see §P2) |
| Namecheap VPS configured | ❌ **blocked: no access** |
| DNS records / real TLS certificates | ❌ blocked: needs VPS IP + DNS access |
| Off-site backups running | ❌ blocked: needs VPS + storage provider |
| Any deployment | ❌ none |

## P15. Phase 15 progress report: Production deployment

**Status: started 2026-12-13** after the owner approved Phase 14 ("Approve, start 15"). Exit criterion
(`DEVELOPMENT_ROADMAP.md`): go-live checklist signed by the owner.

**Gap found at the start, owner decision 2026-12-13:** no vendor website or vendor app had been built (the vendor
API from Phases 4–9 is complete and tested, but stores had no screens, so a pilot could not run). The owner chose to
build the **vendor website first**, as the first part of Phase 15, then the production work; the vendor Flutter app
follows after the pilot.

**PR #7 merged to `main` on 2026-12-22** (vendor website, production containers, deploys, monitoring; merge commit `6f62c7c`). The `images` run on `main` pushed the first images to GHCR. Later work goes on new branches.
**PR #8 merged to `main` on 2026-12-31** (customer-site message fixes, vendor "Sale or rent" label, translation review tooling, local server install, phone apps on staging; merge commit `eb09204`). Every workflow on `main` passed; the `images` run pushed the images for `eb09204` and ran the local-server install and its checks. Next step is the owner's: install on their local server (`LOCAL_SERVER.md`).

| Part | Status |
|---|---|
| Vendor website (`web/apps/vendor`), part 1: sign-in (SMS code; password + second factor for owners and managers), business chooser, invitations, apply with verification documents and submit, business details, account (name, password, sign out everywhere) | ✅ built and tested locally: 11 unit tests, 6 browser tests (desktop and phone, ps RTL at 360 px) against a real API (`web/apps/vendor/e2e/backend.sh`, `DemoVendorSeeder`); added to the `web` CI workflow. Backend: `/me` now says `has_password` (the site needs it; never the password or hash: the `/me` secrets test checks this) |
| Vendor website, part 2: stores (details, open / pause / close, opening hours, own-delivery fees), products (category attributes, photos, variants, send for review, archive / restore / delete), stock and prices per store (sell an item, stock in / out with reasons, counted totals refused when stale, history), discounts | ✅ built and tested locally: 16 unit tests, 10 browser tests (4 new, incl. other businesses' stores and products answering 404 and staff read-only), 11 new API-client contracts from responses recorded by `VendorCatalogFixturesTest`. Products in real-estate, vehicle and handicraft categories (extra details) are left to part 3 |
| Vendor website, part 3a: orders (list, filters, details, every allowed step with reasons, pickup code, returns), deliveries, the business's own drivers (add, edit, stop / start, give an order to one), TolBazar re-dispatch | ✅ built and tested locally: 20 unit tests, 16 browser tests (5 new: real customer orders placed through the API, own delivery to an own driver, decline, pickup with the customer's code, staff cannot cancel, another business's owner gets 404), 5 new API-client contracts from responses recorded by `VendorOrderFixturesTest` |
| Vendor website, part 3b: team and store staff, money (statement, payouts), ratings, real-estate / vehicle / handicraft product details; ZAP scan of the vendor site | ✅ built and tested locally: 21 unit tests, 18 browser tests (2 new in `team.spec.ts`: invite → accept → store role → remove, money and ratings, a handicraft product with its details; Pashto at phone width; staff and another business's owner get 404 for team and money), 6 new API-client contracts from responses recorded by `VendorTeamMoneyFixturesTest`. ZAP scan added to the `zap` CI workflow; passes on GitHub (PR #7), not run locally (its image host is blocked here) |
| Vendor website: grocery and restaurant-food products (closes the part 3b known limit) | ✅ built and tested locally: these categories are offered and edited as ordinary products (the API needs no extra details for them); 22 unit tests (1 new: every category kind the API knows is offered), 18 browser tests (the `team.spec.ts` flow now also creates and renames a grocery product) |
| Vendor website: property "Sale or rent" label | ✅ fixed: the property form reused the customer site's short prefix (en "For", ps "د", fa "برای"), which means nothing as a field label. New `vendor.vertical.purpose`: "Sale or rent" / "پلور یا کرایه" / "فروش یا کرایه", built from words the sites already use; still part of the native-speaker review. Browser test checks it in en and ps; vendor 18/18 browser tests, 22 unit tests, i18n 14 |
| Translation review tooling (go-live 5.5) | ✅ built and tested locally: `web/packages/i18n/scripts/review.mjs export` writes all 2,089 texts (1,920 website / app keys and 169 API messages) with en, ps, fa and empty correction columns as a UTF-8 CSV; `import` applies only filled-in corrections to the JSON and PHP files (one line each), refuses the whole file if a placeholder changes or a text changed since the export, then regenerates the Flutter ARB files. Guide: `TRANSLATION_REVIEW.md`. 3 new i18n tests (17 in all), run on a temporary copy; typecheck clean (`@types/node` added to the i18n package). The review itself waits for native speakers |
| Customer website: Stars redemption confirmation | ✅ fixed (found by a failing CI run on PR #8): after redeeming, the page refreshes to the new balance; when that left too few Stars for the same reward (or none in stock), `RedeemButton` returned early and the "Your coupon is ready" message with the coupon code disappeared. It now stays. The scenario 17 browser test now waits for the refreshed balance before checking the message: it fails on the old component and passes with the fix; customer browser tests 29/29, unit tests 25, typecheck clean |
| Customer website: messages lost on refresh (same pattern as the Stars fix) | ✅ fixed. **Order cancel:** when a cancel was refused because the order had moved on (another tab cancelled it, or the store accepted it), the page refreshed, the actions disappeared and so did the reason; it now stays ("This order can no longer be cancelled."). The checkout browser test now cancels from a stale second tab: it fails on the old component and passes with the fix. **Ratings:** after a new rating the item leaves "to rate", which took the "Thank you for your rating." message with it; the page now shows it at the top (`/ratings?rated=1`). Rating needs a completed order, which no browser test can create, so this was checked once by hand against the local test API (an order part marked completed in the `*_e2e` database): thanks shown and kept, list updated. Other components that refresh after an action were checked: their results are shown by the page itself. Customer browser tests 29/29, unit tests 25, typecheck clean |
| Local server trial (owner request 2026-12-29: "deploy it in local Linux server first") | ✅ `infra/scripts/local-server.sh` + `LOCAL_SERVER.md`. One command installs the same containers, edge proxy and deploy script as the VPS on a computer on the owner's network, as the `staging` environment: names `tolbazar.lan` + `api.`/`vendor.`/`admin.`, HTTPS from a local certificate authority (installed once per device), staging login in front of the websites, demo data, admin account by command. Not production: SMS is not sent (`code <phone>` reads sign-in codes from the log), backups are a plain dump on the same disk before each deploy (`deploy.sh` `LOCAL_BACKUP_DIR`, refused for prod). Tested here end to end with `--build`: install, repeat install (settings kept, backup taken, demo data not loaded twice), HTTPS verified against the CA, website login and API key enforced, sign-in on all three websites in a browser (customer by code, vendor owner by password + code, admin by password + TOTP), update, rollback, stop/start, a backup restored into a scratch database. Not testable here: downloading the images from GitHub's registry (blocked in this sandbox). shellcheck clean. **Follow-up:** CI now runs the install on every change (`images` workflow, with the images it just built) plus `infra/tests/local-server-smoke.sh` (16 checks: HTTPS via the CA, website login on all three sites, demo data, API key, HTTP→HTTPS, sign-in code read by `code`, admin creation, backup), then `update` and the checks again. Two bugs found and fixed: under `sudo` git refused the owner's checkout ("dubious ownership"), which would have stopped the default install at once; and right after `update`/`start` the proxy was still restarting, so the first requests failed (the script now waits until it is healthy). A third, found by the first CI run: an edge proxy started earlier on the same machine leaves the staging network without its fixed subnet, and the deploy refused it; the script now re-creates that network when nothing uses it. Images already on the server are used instead of downloaded again |
| Bug hunt on the local test install (owner choice 2026-12-31) | ✅ A browser walked the three websites signed in as a customer, a vendor owner and an admin, in ps, fa and en, on a phone-sized screen (278 pages), and recorded server errors, page errors and failed requests. Three real bugs found and fixed. **1. Every Pashto and Dari page with a price failed** (cart, Stars, products, auctions, stores, sellers; vendor orders, stores, discounts, ratings, money; admin home and reports): the API image had English locale data only (Alpine's `icu-libs` brings `icu-data-en`), so formatting money in `ps_AF`/`fa_AF` threw and the API answered 500. The image now installs `icu-data-full`; the `images` workflow checks that the API formats AFN in Pashto and Dari, and `local-server-smoke.sh` opens a priced page in both. **2. In Chrome, Pashto dates, numbers and prices turned English** once a page became interactive ("Jan 5, 2027, 2:00 PM", "AFN 1,100"): Chromium ships no Pashto locale data and falls back to English, and React reported a hydration mismatch. Pashto now uses Dari's number data (the same digits and separators) and dates built from Dari's Solar Hijri parts with Pashto month and weekday names (the same names and order as the Flutter apps); a test fails if Pashto formatting asks `Intl` for Pashto data. The vendor and admin percentages had the same problem and now use the shared `formatPercent`. **3. English pages with a time** (auction cards) had a hydration mismatch: Node puts a narrow no-break space before "PM" and Chrome a plain space; dates now use plain spaces. After the fixes the crawl finds no server or page errors. Not bugs: the admin audit log shows event names as code (by design, the filter uses them), CSV exports start a download, and the rate limiter slowed the crawl once it had opened 60+ pages in a burst. Tested here with rebuilt website images and the API image plus `icu-data-full` (this sandbox cannot rebuild the API image: its package mirror is unreachable from the build), so the Dockerfile change itself is proven by CI |
| Bug hunt, part 2: a TolBazar-driver delivery walked through (2027-01-01) | ✅ A customer ordered in the browser with TolBazar delivery; the store accepted, prepared and marked it ready, and a TolBazar driver went online, accepted the offer, picked up and delivered it with the customer's code (through the API, as the vendor site and driver app do), while the customer followed each step on the Pashto order page. It all worked: status, courier name and vehicle, courier position, delivery code, delivered, return window, courier rating, driver earnings (20% commission). Two bugs fixed. **1. Checkout could place a different order than the one on screen:** after the customer changed a delivery option, "Place order" stayed enabled while the new price loaded, and a tap in that moment placed the previous quote (previous method and total). On a slow connection that is seconds. The button now waits and the summary is dimmed (`aria-busy`) until the new price arrives, as the Flutter app already did; the checkout e2e test holds the quote request open and checks it. **2. CI failed on 1 January:** the birth-year rule was `between:1900,<this year>`, so the exported OpenAPI spec held "maximum: 2026" and its freshness check failed on every branch in the new year. New rule `NotAfterThisYear` (error code `MAX`) keeps the check without a date in the spec. **3. CI could not start the edge on some runners:** they run their own proxy on 127.0.0.2:443, and the edge asked for port 443 on every address. New `EDGE_BIND` setting in `edge.env` (default every address, so servers are unchanged); CI uses 127.0.0.1. Reproduced here (this machine has the same kind of proxy): the default failed with "address already in use", 127.0.0.1 started and answered. **4. Admin: a page outside your role showed an error page.** Signed in as each staff role, every linked vendor and admin page was opened in ps/fa/en on a phone (60 vendor, 200 admin): no errors, overflow or raw text. But opening a page by address that the role cannot use (audit log for all but super admin, users for finance and moderators, orders for moderators) gave "Something went wrong" instead of "Your role cannot do this." Fixed on those five pages; the moderator e2e test now checks them in en and ps. **5. A C2C auction walked through in the browser** (seller lists in ps, moderator approves on the admin site, two buyers bid in en/ps/fa, the auction closes, winner and seller see the cash hand-over, seller marks it handed over). It worked, but an outbid buyer was not told: new `viewer.has_bid`, "Outbid" on the auction page (web and app). A seller with a 0% commission was asked to pay AFN 0 at an office: that line now needs an amount above zero. The Flutter changes (model field, note, widget tests) were not run here (no Flutter in this container); CI runs them. Open questions for the owner: delivery fees have puls (e.g. ؋81.62, so the cash total is ؋11,331.62), because the per-km part is rounded up to the pul; should fees be rounded to whole afghanis? And the customer sees no "courier has arrived" message (the page says "on the way" until delivered) |
| Phone apps on staging / the local server | ✅ Both apps could not use a staging API: the edge answers it only with `X-Staging-Key` (its config said "configured in the staging app builds", but no app sent it), Android apps do not trust a user-installed certificate authority, and photos on the staging site asked for the website login. Now: both API clients send `STAGING_KEY` when the build sets it (`--dart-define`, empty by default; 2 tests per app), **debug** builds trust user-installed CAs (`network_security_config.xml`, `debug-overrides` only; release builds unchanged), staging serves `/storage/media/` without the login (public on production too), and `local-server.sh apps` prints the build commands. Customer app 59 tests, driver app 17, `flutter analyze` clean for both; local-server smoke test has a new photo check (17 checks, all pass here). Not done here: building and installing an APK (no Android SDK in this sandbox; CI builds both debug APKs) |
| Production containers: API image (php-fpm, PHP 8.3 with pgsql, redis, intl, gd WebP/AVIF, opcache; non-root; config from the environment, refuses to start without its settings or with debug on), its nginx (only `index.php` runs, `/storage/media/` read-only with a one-year cache, other storage 404), the queue worker and scheduler from the same image, three Next.js standalone images (read-only filesystem); Compose services behind profile `app` with fixed subnets for trusted proxies; `GET /api/v1/health` (database and Redis, 503 without details) | ✅ built and run locally: all five images build; a full stack started with `infra/scripts/deploy.sh dev` (migrations as `tolbazar_owner`, the app as `tolbazar_app`); checked: health, categories, a photo served and a private document refused, an OTP request through the queue worker, scheduler commands, all three sites rendering in Pashto. Backend 330 tests: 329 passed, 1 skipped (3 new health tests) |
| CI/CD: `images` workflow (build, image checks, deploy on a throwaway stack, smoke checks, push to GHCR tagged with the commit on `main`); `infra/scripts/deploy.sh` (backup → pull → migrate as owner → start → health and smoke checks → record; automatic return to the previous tag on failure; `--rollback`) | ✅ deploy, automatic rollback after a broken release, and manual rollback tested locally; the workflow passes on GitHub (PR #7, 2026-12-20): build, image checks, throwaway deploy, smoke and monitoring checks; images are pushed to GHCR from `main` only, so the first push follows the merge. Deploys stay a manual step on the VPS (no production SSH key in GitHub) |
| Monitoring and alerting: `infra/scripts/monitor.sh` every 5 min (`tolbazar-monitor@<env>.timer`): disk, memory, containers, API health, failed jobs, outbox and queue backlog, backup age, TLS; pings a dead-man's-switch URL (`MONITOR_URL`) or reports the problems to it; external uptime monitor on the health endpoint and the three sites (runbook §7) | ✅ tested locally: all checks pass on a healthy stack; a stopped scheduler, a failed job and a stuck outbox event were all reported to a local alert URL; also runs in the `images` workflow. Error reporting and off-server logs wait for an owner decision on a provider |
| Backup-recovery drill on the real server (from Phase 14) | ❌ blocked: no VPS / backup storage yet |
| Store listings (Play Store / App Store) | ❌ blocked: app-store developer accounts, signing keys |
| Production smoke tests, go-live checklist | 🟡 `infra/tests/app-smoke.sh`: 45 read-only checks through the edge (API, three websites in ps / fa / en, error format, headers once each, shared request id, photos, private files, HTTPS); passes locally against a production-mode stack behind the edge and fails when the API is down; runs in the `images` workflow. Edge fixes found by it: security headers were sent twice with different values (the edge now adds its baseline only when the app sent none) and the API ignored the edge's request id (now reused; 1 new test; backend 331 tests: 330 passed, 1 skipped). Client IP through the edge checked, spoofed `X-Forwarded-For` ignored. `GO_LIVE_CHECKLIST.md` written (owner sign-off is the Phase 15 exit criterion). Open blockers listed there: VPS access, backup storage and drill, alerting account, SMS provider, DNS cut-over |
| Website page cache in read-only containers | ✅ fixed: the customer site logged `ENOENT` each time it regenerated a page or cached API data (it tried to write under `.next/` in its read-only container; seen in the CI logs). All three sites now keep that cache in memory (`experimental.isrFlushToDisk: false`). Checked locally with the production image, read-only as in the stack: no errors, and pages still regenerate after 60 s (STALE, then a fresh HIT). Unit tests: customer 25, vendor 22, admin 21. The `images` workflow now fails if a site logs a file-system write error, and names any process holding port 443 before the edge starts |
| Edge open-file limit | ✅ fixed: nginx asked for 65535 open files per worker (`worker_rlimit_nofile`) and logged a `setrlimit ... failed` alert wherever Docker allows fewer (20000 in the local test machine; small VPSs can be similar), keeping the container's limit instead. Now 16384, which covers 4096 connections × 2 (client + upstream). Checked locally: workers get 16384, no alert, app smoke test 43/43. Setting a higher limit in Compose instead was tried and rejected: the container then fails to start on such hosts. The `infra` workflow now fails on any nginx `alert`, `crit` or `emerg` log line |

## P14. Phase 14 progress report: Testing & security

**Approved 2026-12-13** (owner chose "Approve, start 15"). Load-test p95 targets agreed the same day, stricter than proposed: search 300 ms, checkout 800 ms, bidding 300 ms (`loadtest/report.py`). The local run still passes 50 search, 10 checkout and 30 bid flows/s under them. The backup-recovery drill moves to Phase 15, on the real server.

**Status: started 2026-12-10** after the owner approved Phase 13 ("Approved"). Exit criterion (`DEVELOPMENT_ROADMAP.md`):
all 22 mandatory scenarios green in CI, and a load-test report.

| Part | Status |
|---|---|
| Scenario traceability: every mandatory scenario test tagged with its number; CI runs each of the 22 groups and fails if one is missing or red; report as a CI artifact | ✅ 34 tests tagged across 18 files; `backend/scripts/scenarios.sh` run locally: all 22 groups green (scenario 22: 68 tests with datasets). CI step and `scenario-report` artifact added |
| Full regression in CI: backend, customer and admin browser tests, Flutter | ✅ already in CI (backend, web, mobile workflows) |
| OWASP ZAP baseline scan of the customer and admin websites in CI (passive, against the CI stack) | ✅ `zap` workflow and rules (`security/zap/`); passes in CI on 36b7318. The first run found product pages answering 500 once the crawl used up the API's per-address browse limit (all from 127.0.0.1 in CI; production forwards the visitor's address). The limit is now configurable and the scan raises it. It also flagged media without `nosniff`, which only happens through the CI-only media proxy (production nginx sets it); that rule is out of scope for `/storage/media/` only. Remaining warnings (CSP `unsafe-inline`, Spectre isolation headers, suspicious comments in bundles) are reported, not failing |
| k6 load tests for checkout, search and bidding, run against the CI stack; the report says the numbers are from a CI runner, not the production VPS | ✅ `loadtest/` (k6 script, runner, report) and the `loadtest` workflow (report in the run summary and as an artifact). Local run on a 4-core development container (PHP built-in server, database search), **not the VPS**: highest passing rates 50 search flows/s, 10 checkout flows/s, 30 bid flows/s, with 0% unexpected responses at every step. The CI run on 36b7318 (GitHub runner, Meilisearch) also had 0% unexpected responses; request p95 stayed under target up to 25 search, 10 checkout and 20 bid flows/s. p95 targets agreed 2026-12-13: search 300 ms, checkout 800 ms, bid 300 ms (all local passing steps stay under them). Rerun on staging in Phase 15 |
| Flutter integration tests (customer and driver apps against a real API) | ✅ customer: search in Pashto, pickup checkout, auction bid; driver: online, real order offered, pickup, delivery with the customer's code. Run locally headless (`flutter-tester`): 4/4 passed. In CI on 36b7318 both the headless run and the Android emulator run (API 34) passed |
| Backup-recovery drill | 🟡 restore test exists and passed locally in Phase 2; the drill on the real server moves to Phase 15 (blocked until a VPS and backup storage exist) |

## P13. Phase 13 progress report: Admin dashboard & analytics

**Approved 2026-12-10** (owner: "Approved").

**Status: started 2026-12-09** after the owner approved Phase 12 ("Continue"). Design: `ADMIN_DASHBOARD.md` (admin
web app over the admin API built in earlier phases; new users, orders, audit log, dashboard and reports endpoints).

| Part | Status |
|---|---|
| Design `ADMIN_DASHBOARD.md` | ✅ written |
| Admin backend: `/admin/me`, dashboard (work queues registered by each module, KPIs), sales report (JSON and CSV) and finance report, users (search, suspend / reinstate, staff roles with self and last-super-admin guards), orders search and detail, audit log; new permissions | ✅ 7 tests (permission matrix per role, report figures, CSV, guards, audit records, demo staff sign-in); backend 316 tests: 315 passed, 1 skipped |
| API client: typed admin methods and zod contracts checked against responses recorded by the backend tests (9 new fixtures), plus 17 recorded responses from the older admin list endpoints | ✅ api-client 65 tests |
| Admin web app `web/apps/admin` (staff only, noindex, never cached): sign-in with password then authenticator code (token only in an HttpOnly, SameSite=Strict cookie, 30-minute idle expiry); navigation from the caller's permissions; dashboard (work queues linking to their screens, KPIs, 14-day sales chart); reports (sales by day / province / store / payment method, CSV download; finance summary); users (search, detail with sessions, suspend / reinstate with a reason, staff roles); orders (search, detail with store orders, commission and status history); audit log; review and approval screens for businesses, products, drivers, unassigned deliveries (assign a driver), auctions, auction disputes, ratings, refunds, vendor and driver payouts, commission rules, reconciliations, Stars rules, rewards, campaigns and adjustments, all driven by one registry that is checked against the OpenAPI spec and the recorded responses; ps / fa / en text | ✅ 15 unit tests; 6 browser tests against a real API (sign-in with TOTP and a wrong code, a moderator's navigation and a refused finance screen, a business approved from the dashboard queue, a customer suspended and reinstated, audit log and CSV download, Pashto / Dari on a phone without sideways scrolling) |
| Remaining admin screens: typed **create forms** (commission rules; Stars rules, rewards, campaigns, adjustments; delivery fee rules and zones; categories and category attributes; driver payouts, COD remittances, seller commission payments), amounts typed in afghanis and sent in minor units without floats, percentages as basis points, dates as Kabul time, the refused field marked and what was typed kept; **business and driver documents** (opened through the admin app, approve / reject); **finance journal** with lines and one-time reversal; **flagged bids** with seller suspend / reinstate; **Stars wallet** (balances, movements, freeze / unfreeze) and **Stars reconciliation**; zone activate / deactivate, fee rule deactivate. Backend: flagged bids now name the seller profile the suspend action takes; the demo seeder adds a one-page DEMO licence | ✅ 21 unit tests (each form field is a documented body property, every required property is a required field, no field shadows a hidden key, money / percent / Kabul-time parsing); 8 browser tests (adds: a document opened and reviewed, a zone, a fee rule with a refused rate kept in place, a category with an attribute, a wallet frozen and unfrozen; finance proposes a commission rule); backend 316 tests: 315 passed, 1 skipped |

### Not built yet in the admin web app (the API for each exists and is permission-tested)
- **Editing** what already exists: a category's names, sort order or active flag; a category attribute (change or delete); a zone's name or map area (zones can be activated and deactivated). New ones can be created.
- A map to draw a zone: the area is pasted as GeoJSON for now.
- Searching the finance journal by entry type or source (the list pages back 50 entries at a time).

## P12. Phase 12 progress report: Ratings & verticals

**Status: started 2026-12-08** after the owner approved Phase 11. Design: `RATING_SYSTEM.md` (feedback ratings of
stores and drivers from real completed orders, moderation, store replies, reports, aggregates; then the real estate,
vehicles and handicrafts verticals). Ratings are **not** Stars: separate module, tables, UI and wording.

| Part | Status |
|---|---|
| Design `RATING_SYSTEM.md` | ✅ written |
| Ratings backend: schema with database guards, eligibility through Orders and Delivery contracts, rate a store and the driver separately, edit window, contact details refused, held-for-moderation signals, reports, store replies, moderation with an append-only log, average + Bayesian score on stores and drivers, nightly `ratings:recompute` | ✅ 9 tests (scenarios 18, 19); backend 303 tests: 302 passed, 1 skipped |
| Ratings screens, website: `/ratings` (what to rate, with a 1–5 form, topic scores and comment; ratings given with status, store reply and edit within the window), account link, store-page ratings section (summary, score bars, topic averages, ratings with replies, report, more) | ✅ 2 browser tests (empty states and sign-in; rating itself needs a completed order 72 h after hand-over, covered by the API tests) + BFF validator unit test |
| Ratings screens, app: ratings screen with a rating sheet (rate and edit), account entry, store-page ratings section with report | ✅ 5 widget tests + fixture parsing |
| API client: typed ratings methods and zod contracts checked against responses recorded by the backend tests; ps/fa/en ratings text | ✅ |
| Verticals backend (`RATING_SYSTEM.md` B1): `Verticals` module and contract, property / vehicle / handicraft details on products and auctions with database guards, validation per category vertical, VIN private, enquiry-only real estate and vehicles (cart refusal, store phone after sign-in), filters on all three search engines | ✅ 5 tests; backend 309 tests: 308 passed, 1 skipped |
| Verticals screens: details card on product and auction pages (website and app), contact button instead of Add to cart, vehicle / property filters on the website search page; ps/fa/en text; DEMO store "Kabul Motors" | ✅ 3 browser tests (full run 28/28), 4 widget tests + fixture parsing (app 57/57, driver app 15/15), 56 contract tests |

### Still open (owner decisions)
1. **Classifieds**: non-auction C2C listings (`listings`) are not built; customers sell vehicles and property by auction. Wanted?
2. **Enquiry-only policy**: real estate and vehicle products cannot be bought through the cart and TolBazar takes no commission on enquiries (config `tolbazar.verticals.enquiry_only`). Confirm, or choose a listing fee.
3. **Native-speaker review** of the Pashto and Dari ratings and verticals text.
4. Moderation screens for ratings come with the admin panel; the admin API exists.

**Approved 2026-12-09** (owner: "Continue"), with items 1–3 left open.

## P11. Phase 11 progress report: Stars & rewards

**Status: started 2026-12-08** after the owner approved Phase 10 ("Approve continue"). Design: `STARS_ENGINE.md`
(append-only ledger with lots, earning from completed purchases, maker-checker for every rule and manual award,
rewards that issue platform-funded coupons used at checkout, nightly expiry and reconciliation).

**Reward economics are not decided.** How many Stars per afghani, when they become usable, when they expire and what
rewards cost and are worth are rows that admins propose and a second admin approves. None exist until the owner sets
them; demo values (for screens and recorded test responses) will live only in the labelled demo seeder.

| Part | Status |
|---|---|
| Stars module: wallet, append-only ledger with lots (FIFO, expiry), consumptions, rules, campaigns, reward items, coupons, redemptions, adjustments, reconciliation issues | ✅ built (database guards: unique keys, sign and status CHECKs, append-only triggers, approver ≠ requester) |
| Earning from `orders.vendor_order_completed` (purchase amount on goods paid, first order) and `identity.user_registered`; caps per period; pending days; campaigns with budget; frozen wallets | ✅ |
| Admin API (`stars.manage`): rules, campaigns, rewards, adjustments, wallet view, freeze, reconciliation; every proposal needs a second admin; audit records | ✅ |
| Customer API: wallet, history, public rewards, idempotent redemption → coupon, my coupons | ✅ |
| Checkout: coupon on the quote, split across stores by goods share, used in the order transaction, returned if every store order is cancelled | ✅ |
| Finance: `stars_discount` entry (Dr `expense:promotions:stars` / Cr store payable) at completion; commission on pre-coupon prices | ✅ |
| Jobs: `stars:release-pending` (hourly), `stars:expire` (00:20 Kabul), `stars:reconcile` (01:40 Kabul) | ✅ |
| Tests: scenarios 14–17, redemption race (two processes), recorded customer responses | ✅ 294 backend tests: 293 passed, 1 skipped (optional real-Meilisearch test) |
| Customer website: `/stars` (balance, pending, expiring soon, earned / redeemed / expired, rewards with Redeem, my coupons, history with "more"), account link, coupon choice at checkout with the discount and the reason a coupon cannot be used, Stars discount on the order page. ps/fa/en | ✅ 2 browser tests (scenario 17 end to end; Dari right-to-left at 320 px); full Playwright run 23/23 |
| Customer app: Stars screen (same content; Redeem keeps its idempotency key across a retry after a lost response), account entry, coupon choice at checkout, Stars discount on orders. ps/fa/en | ✅ 6 widget tests; app suite 46/46, driver app 15/15 |
| API client: typed Stars methods; zod contracts checked against responses recorded by the backend test | ✅ 52 contract tests |
| Demo data: DEMO rules, three DEMO rewards (one out of stock) and a DEMO customer (+93 799 009 002) with 150 Stars, labelled DEMO in the demo seeder only | ✅ |

### Still open (owner decisions)
1. **Reward economics**: Stars per afghani, pending days, expiry, reward costs and values, caps. Nothing is active until two admins approve rows; the demo values are not a proposal.
2. **Native-speaker review** of the new Pashto and Dari Stars text.
3. Admin screens for Stars (rules, rewards, awards, reconciliation) come with the admin panel; the admin API exists.

**Approved 2026-12-08** (owner: "Approve, start Phase 12"), with reward economics and the native-speaker review left open.

## P10. Phase 10 progress report: C2C auctions (cash only)

**Status: approved 2026-12-08** (owner: "Approve continue"). Backend, customer website and app screens built and tested. Customers can sell items by auction to other customers: a
seller profile, a draft with photos, moderation, live bidding with anti-sniping, closure with the right winner, and cash
at handover between the two people. TolBazar earns a commission on completed sales, which the seller pays at the office.
Design: `AUCTION_ENGINE.md`; tables `DATABASE_SCHEMA.md` §9; endpoints `API_DOCUMENTATION.md` §3.7. Not deployed.

### What was built
| Area | What exists |
|---|---|
| Selling | Seller profile (verified phone required), drafts with up to 8 photos, submit to review (photo, duration 1 h–14 days, at most 20 open auctions per seller), cancel only without bids. Moderators approve (live now, or scheduled), reject with a reason, cancel, suspend and reinstate sellers |
| Bidding | One transaction with the auction row locked and the **database clock** (ADR-08): first bid ≥ starting price, then current + increment; the seller cannot bid (also a database trigger); a typo ceiling of 10 × current; no outbidding yourself; idempotent by `Idempotency-Key`. Bids are append-only |
| Anti-sniping | A bid in the last 2 minutes extends the end by 2 minutes, at most 10 times (settings copied onto each auction) |
| Closure | `auctions:close-due` every minute, one auction per transaction, `SKIP LOCKED`, rerun-safe. Highest bid ≥ reserve (or starting price) → `won` and one sale; otherwise `unsold`. The reserve amount is never shown to bidders |
| Cash at handover | The seller marks it handed over (pickup or seller delivery); the buyer confirms receipt, or it completes 7 days after handover. After 3 days without a handover the seller can report a no-show. The buyer can open one dispute; a moderator decides for the seller (completed) or the buyer (refunded) |
| Commission | Auction rules in `commission_rules` (stream `auction`, global or category, two-admin approval as in Phase 9). Rate snapshotted at closure, **charged at completion** to the seller's receivable; the seller pays at the office (finance records it, never more than owed). A seller who owes commission cannot submit new auctions |
| Privacy and fraud signals | Bidders shown as "Bidder N"; phone numbers only to the buyer and seller of a won auction. Bids from a new account or sharing an IP with the seller are **flagged** for moderators, never refused |
| Schedules | `auctions:start-due` and `auctions:close-due` every minute, `auctions:complete-due` hourly |
| Customer website (2026-12-08) | `/auctions` (live, starting soon, ended; sort; search box), auction page (photos, countdown, reserve met or not, bid form with the minimum, watch, masked bid history refreshed every 10 s), seller page, **My auctions** (my bids with "outbid", watching, won, sold, selling) with the after-sale steps (handed over, received, no-show, report a problem), and **Sell** (seller profile → draft → photos → send for review, cancel). Entry points: header gavel, home "Auctions" section, account page. ps/fa/en |
| Customer app (2026-12-08) | Auctions (home bar and account), auction screen with bidding and watch, seller page, My auctions (bids, watching, won, sold) with the same after-sale steps. ps/fa/en. **Listing an item is on the website only for now** (the app has no photo picker yet) |
| Demo data | The demo seeder adds a DEMO seller with two live auctions and one scheduled one (labelled DEMO) |

### Test results (2026-12-07)
- Backend: **280 tests; 279 passed, 1 skipped** (the opt-in real-Meilisearch test). New: 12 in `tests/Feature/Auctions/AuctionTest.php` (scenarios 10, 11, 13; anti-sniping and its limit; cancellation rules; commission charged, blocking and office payment; no-show and disputes; auto-completion; scheduled start; flags; seller suspension; tenancy and permission checks) and `tests/Concurrency/ConcurrentBidTest.php` (scenario 12: two processes bid the same amount; one is accepted, the other waits on the lock and is refused against the new minimum). Pint passes. OpenAPI re-exported (30 auction paths) and web API types regenerated; web typecheck passes.
- Screens (2026-12-08): web API client **44 tests** (13 new contracts parse the recorded auction responses); web unit **24**; i18n **14** (ARB files in sync); browser tests **21 passed** against the real API, 3 new (guest browsing in Pashto is sent to sign in to bid; scenario 11 in the browser: bid, lead, history, My bids, watch; scenario 10 in the browser: seller profile, draft, refused without a photo, photo upload, send for review). Flutter customer app **40 passed** (12 new: amount parsing in three digit sets, countdown, recorded responses; guest browsing in Pashto; a bid typed in Dari digits, a dropped connection retried **with the same Idempotency-Key**; "someone bid first" reloads the minimum; watch, masked history, seller page; buyer reports a problem; seller marks handed over; ps and fa at 320 px), driver app 15, design system 29, `flutter analyze` clean. Backend **281 tests; 280 passed, 1 skipped** (a new test records the auction responses for both clients).

**Found while building the screens:** in the Flutter app, "Try again" and pull-to-refresh on every loading screen called `setState` with a function that returned a Future, which Flutter rejects in debug builds (release builds ignored it). Fixed in `AsyncView`; the new dispute test covers the reload. Also, the selling tab showed an auction's status twice.

**Found while building:** commission rules were compared with PostgreSQL `now()` (the transaction's start) while their start time came from the application clock, so a rule approved a moment earlier could be ignored inside the same transaction. This made the scenario 20 test fail intermittently; rules are now matched against the database wall clock.

### Decisions and deviations (please review)
1. **Cash only, no escrow** (owner, 2026-12-07): the buyer pays the seller at handover; TolBazar holds no money. Deposits and online payment wait for a provider.
2. **No TolBazar-driver delivery for auctions yet**: pickup or seller delivery only (needs store-less pickups in Delivery).
3. **Commission is charged at completion** and owed by the seller (not netted, since TolBazar never holds the sale money). Default limit of owed commission before blocking: 0 AFN (`AUCTION_MAX_COMMISSION_OWED`).
4. If the planned start passes while an auction waits for review, approval **starts it now and keeps the planned duration** (instead of rejecting it).
5. Shill-bidding signals only flag bids; moderators decide.
6. Browse uses PostgreSQL, not Meilisearch; clients poll instead of realtime updates.
7. Defaults (all in `config/tolbazar.php` → `auctions`): 2-minute anti-sniping window and extension, 10 extensions, 1 h–14 day duration, 8 photos, 20 open auctions per seller, 3 days to pay, 7 days to auto-complete.

### Not built yet in this phase
- **Refreshed home-page visual baselines**: the home page now has an auctions section and a header gavel, so the CI baselines (`home-{ps,fa,en}.png`) must be re-rendered (Actions → web → Run workflow, "update snapshots") before the next pull request; locally the pixel comparison is skipped.
- **Listing an item from the app** (needs a photo picker plugin and camera permissions); the website covers it.
- Moderator screens come with the admin dashboard (Phase 13); the APIs exist now.

### Needs the project owner
1. **Auction commission rate** for the pilot (none until finance staff create and approve a rule; sales then complete with 0 commission and show under commission gaps).
2. Confirm the defaults in decision 7 and the 0 AFN owed-commission limit.
3. Whether the app should also **list items for auction** in this phase (photo picker), or the website is enough for the pilot.
4. **Native-speaker review** of the new Pashto and Dari auction text (screens and errors).
5. Review the results above and **approve Phase 10** (or request changes) before Phase 11 (Stars & rewards).

## P9. Phase 9 progress report: Payments & finance (cash only)

**Status: approved 2026-12-07** (PR #4 merged). Every cash movement on TolBazar is now a balanced, append-only journal entry:
cash collected by TolBazar drivers, sales settled to stores, sales commission, refunds, driver cash hand-ins and payouts to
drivers and stores. There is **no online payment**: no provider is contracted, so no provider code, webhooks or `payments`
table exist. Design: `FINANCE_ENGINE.md`; tables `DATABASE_SCHEMA.md` §12; endpoints `API_DOCUMENTATION.md` §3.6. Not deployed.

### What was built
| Area | What exists |
|---|---|
| Ledger | `ledger_accounts`, `journal_entries`, `journal_lines`, `account_balances`. Database triggers refuse an unbalanced entry at commit and any change to posted entries; corrections are reversal entries (one per entry, reversals not reversible). Every posting has an idempotency key, so a replayed event never posts twice |
| Postings from events | TolBazar driver delivers → driver holds the cash, goods wait in `orders_in_progress`, driver earning and delivery commission booked. Order completes (return window over) → goods settled to the store less commission; for store delivery or pickup the store owes the commission. Refund approved / paid → customer refund payable / cash out |
| Commission rules | Scopes business → category (nearest ancestor) → global, priority, validity. **Four-eyes**: a rule is pending until a different admin approves it. Rate and rule id are snapshotted per order item at placement; the amount is charged at completion, so returned orders never pay commission. Orders without a rule are listed as gaps. No rule exists until finance staff create one |
| Refunds | Finance approves; above `FINANCE_REFUND_SECOND_APPROVAL_OVER` (default 5 000 AFN) a **second, different** admin must approve; then the cash is handed over (paid). For store delivery or pickup the store already gave the cash back, so approval completes the refund |
| Cash and payouts | Driver cash hand-ins (≤ cash held); driver payouts (cash, or kept from cash held) paid by an admin other than the creator; store payouts requested by the owner (≤ available), approved by finance and paid by a **different** admin, netting any commission the store owes |
| Reconciliation | `finance:reconcile` nightly (01:15 Kabul): ledger (entries balance, debits = credits, balances = lines) and driver cash (the day's delivered TolBazar-driver jobs vs cash posted). Mismatches stay open for staff to resolve and are logged as errors |
| APIs | Store statement and payouts (owner/manager; payouts owner only), driver balance in `/driver/earnings`, admin journal, accounts, gaps, hand-ins, payouts, refunds, reconciliations, commission rules. New permissions `finance.view`, `finance.operate`, `finance.rules`, `refunds.approve` (admin_super, admin_finance) |

### Test results (2026-12-07)
- Backend: **267 tests; 266 passed, 1 skipped** (the opt-in real-Meilisearch test). 7 new in `tests/Feature/Finance/FinanceTest.php`: scenario 20 (a TolBazar-delivered order through delivery, hand-in, settlement, driver payout and store payout; trial balance 0; reconciliation matched; the database refuses changed, deleted and unbalanced entries), scenario 21 (two-admin refund, cash paid back, reversal once only, audit records), cash mismatch recorded and resolved, store commission netted from its payout, commission gaps, rule resolution, and permissions/tenancy (404 across businesses, role checks). Pint passes. OpenAPI re-exported (25 new paths) and web API types regenerated; web typecheck and unit tests pass.
- No app screens changed: finance screens come with the admin dashboard and vendor app (Phase 13).

**Found while building:** admin test sessions expire during the 73-hour time jump used to close the return window; the tests now return to the present after completing orders.

### Decisions and deviations (please review)
1. **Cash only** (owner, 2026-12-07). Online payments, provider clearing accounts and webhooks come with the first contracted provider. The roadmap's WAL/PITR entry criterion "before live payments" stays open for that step.
2. **Commission is charged at completion**, not at delivery, so a return never needs a commission reversal.
3. **Delivery commission stays on `delivery_fee_rules`** (Phase 8); `commission_rules` covers sales only. `categories.commission_bps_default` is not used.
4. **Retiring a commission rule needs one admin** (it can only stop a rate); creating one needs two.
5. A store that delivers itself or hands over at pickup keeps the cash; the commission it owes is **netted from its next payout** (no invoicing yet).
6. Refunds stay in the Orders module (its `refunds` table); Finance only posts entries from the events.
7. The ledger is single-currency (AFN) in practice; the columns carry a currency for later.

### Needs the project owner
1. **Commission rates for the pilot** (global, and any category or store rates). Until a rule is approved, sales complete with 0 commission and appear under commission gaps.
2. Confirm the **second-approval threshold for refunds** (5 000 AFN).
3. A **payment provider** when online payments are wanted (then the provider adapter, webhooks and reconciliation against provider reports).
4. **Native-speaker review** of the new Pashto and Dari error text.
5. Review the results above and **approve Phase 9** (or request changes) before Phase 10 (C2C auctions).

## P8. Phase 8 progress report: Three-model delivery

**Status: approved 2026-12-07.** A vendor order now reaches the customer in one of three
ways: a **TolBazar driver** (dispatched in waves), the **store's own driver**, or **customer pickup** (Phase 7). Design:
`DELIVERY_ENGINE.md`; tables `DATABASE_SCHEMA.md` §8; endpoints `API_DOCUMENTATION.md` §3.5. Not deployed.

### What was built
| Area | What exists |
|---|---|
| Delivery zones (Geography) | `delivery_zones` (PostGIS MultiPolygon, ps/fa/en name, province, active); admin API with GeoJSON validation |
| Fee rules | `delivery_fee_rules`: zone or all zones, base, per km, min, max, surge and platform commission (basis points), validity, priority. Admin API. **No amounts in code or config** |
| Checkout | TolBazar delivery is quoted when the store allows it, the store and the address are inside an active zone and a rule matches; otherwise the reason (`ADDRESS_REQUIRED`, `OUT_OF_AREA`, `NOT_YET_AVAILABLE`). ETA = preparation + travel estimate |
| Drivers | Customers apply (`/driver-application`, documents in private storage); TolBazar approves, rejects, suspends, reinstates (`drivers.review`). Stores add their own drivers by mobile number and deactivate them (`vendor_drivers`, separate table and code path) |
| Jobs | A job opens when a delivery order becomes `ready` (outbox consumer, idempotent): fee/commission/earning snapshot, fee breakdown, hashed customer delivery code. Cancelling the order cancels the live job |
| Dispatch | `delivery:dispatch` every 10 s: waves of 3 offers for 30 s, radius 3 km growing by 2 km to 15 km, candidates approved + online + fresh position + under capacity, nearest first (then rating, then longest idle). **First accept wins** (row locks + conditional update). After 5 waves the job is escalated to the admin dispatch queue |
| Courier flow | Arrived at store → picked up (order → `out_for_delivery`) → arrived → **customer's 6-digit code** (order → `delivered`, proof `otp`, driver earning `pending`). 5 wrong codes lock it. Failed delivery with a reason (order back to `ready`), release before pickup |
| Vendor delivery | Staff assign/reassign one of their **active** drivers before pickup; re-dispatch to TolBazar drivers after a failed attempt. A driver of another business is 404 and impossible in the database |
| Positions | `POST /driver/locations` (up to 50 points); live position on the driver row; history in monthly partitions, 90 days (`delivery:ensure-partitions`, `delivery:prune-locations`) |
| Driver app (Flutter, new) | `mobile/apps/driver`: SMS sign-in (approved/suspended TolBazar drivers and active store drivers only), online switch that sends the position first, offers with countdown (accept/decline), job screen with **OpenStreetMap** map, store and recipient details with call buttons, the delivery steps, code entry, failure reasons, release, earnings. Location every ~10 s on a job and ~60 s online, offers every 5 s (app open; foreground only). ps/fa/en, right-to-left |
| Customer tracking | Website order page and app order screen show, for store parts on their way: status, courier's first name and vehicle, time of the last position and the **delivery code** to read out at the door; refreshed every 15 s (website BFF route `/bff/orders/{o}/vendor-orders/{vo}/delivery`) |

### Exit criteria (measured 2026-12-07)
| Criterion | Result |
|---|---|
| Scenario 6: each vendor uses a different fulfilment method | ✅ One order, three stores: a TolBazar driver (offer → accept → pickup → positions → code → delivered, earning recorded), the store's own driver (assigned by staff → delivered with the code), and pickup with the pickup code. The customer's tracking shows the courier, the position only after pickup, and the code only while on the way |
| Scenario 7: independent driver receives an eligible job | ✅ Offline, not-yet-approved, stale-position, at-capacity and too-far drivers get nothing; the nearest are offered first; the radius grows per wave; a second accept gets `409 OFFER_TAKEN`; escalation after the last wave and admin assignment |
| Scenario 8: vendor driver cannot access another vendor's orders | ✅ API: the driver sees only their business's jobs; every vendor delivery route is 404 for another business. Database: cross-business and cross-model assignments are refused by the composite FK and trigger |
| Scenario 9: customer pickup completes | ✅ Handed over only with the customer's code |
| Concurrency: two drivers accept together | ✅ Two real processes accept the same job at the same moment: exactly one gets it, the other `409 OFFER_TAKEN`. Run 3 times on its own and in the full suite, passed every time |

### Test results (2026-12-07)
- Backend: **260 tests; 259 passed, 1 skipped** (the opt-in real-Meilisearch test). 16 new (scenarios 6–9, quote reasons, code lock, failed delivery, release/cancel, vendor assignment, onboarding, zones and fee rules, tenancy ×3, the accept race). Pint passes. OpenAPI re-exported (39 delivery paths) and web API types regenerated.
- Driver app: `flutter analyze` clean; **15 widget tests passed** (sign-in, not-a-driver message, sign-out goes offline, online reports the position first, no location → stays offline, decline, `OFFER_TAKEN`, accept → pickup → wrong code → right code, failed delivery needs a reason, release, store driver view, suspended driver, earnings, ps and fa right-to-left at 320 px).
- Customer app: **29 widget tests passed** (1 new: a store order on its way shows the courier and the delivery code, from a response recorded from the API).
- Website: unit tests **86 passed** (api-client 29 incl. the recorded tracking contract, customer 20 incl. the tracking states); typecheck and production build pass. The end-to-end browser suite was **not re-run** in this phase (the order page only adds a panel for parts that are ready or on their way).

**Found while building:**
1. The web client's checkout schema did not know the new `OUT_OF_AREA` reason, so a quote for an address outside every zone would have failed to load. Fixed in the schema, the messages (ps/fa/en) and the app.
2. The two concurrency tests shared a helper defined in one of them; run alone, the new one failed. The helper moved to `tests/Pest.php`.

### Decisions and deviations (please review)
1. **Who may use the Driver app is decided by the Delivery module** (approved or suspended TolBazar drivers, active store drivers), not by a role. Suspended drivers can sign in to see their history but get no offers.
2. **No automatic re-dispatch after a failed delivery.** The goods go back to the store; the store cancels, re-dispatches or assigns another of its drivers.
3. **The job's fee is what the customer paid**; the commission split uses the current rule's basis points. Driver earnings stay `pending` until the ledger exists (Phase 9); collected cash is recorded, not yet reconciled.
4. **Admin assignment ignores a driver's capacity** (an operator's decision); dispatch respects it.
5. **Polling, not websockets**, until the application servers are deployed (Reverb later; same endpoints).
6. **Foreground location only.** The driver keeps the app open while working; background tracking needs extra Android/iOS permissions and store review.
7. Map tiles come from `tile.openstreetmap.org` with attribution. Its usage policy does not allow heavy production traffic: before launch we need our own tile server or a paid OSM-based tile provider (ADR-12 follow-up).
8. The customer sees the courier's last-position time, not a live map (v1).
9. Applying to drive is an API (`POST /driver-application`); the customer-app screen for it, the store's driver screens and the admin screens (zones, fee rules, driver review, dispatch queue) come with the vendor app and admin dashboard (Phase 13).
10. Recorded fixtures: the tracking response is saved from backend scenario 6 (`RECORD_FIXTURES=1 php artisan test --filter="scenario 6"`) because the demo-data recorder cannot drive a delivery. The Driver app tests use a hand-written test-only backend that follows the API's JSON shapes.

### Needs the project owner
1. **Delivery zones and fee rules for the pilot** (Kabul area polygon, base fee, per km, min/max, surge, platform commission %). Until they exist, TolBazar delivery shows "coming soon" at checkout.
2. A **map tile provider** for production (see decision 7).
3. Confirm dispatch tuning: 3 drivers per wave, 30 s to accept, radius 3 → 15 km, 5 waves, 5 wrong-code attempts.
4. **Native-speaker review** of the new Pashto and Dari text (Driver app, tracking, new errors).
5. Review the results above and **approve Phase 8** (or request changes) before Phase 9 (payments and finance).

## P7. Phase 7 progress report: Multi-vendor orders

**Status: approved 2026-12-07.** Checkout, order placement, the vendor order state machine, cancellations, returns and refund requests are done in the API, and customers can check out and follow their orders on the **website and in the app**. Store-side order screens wait for the vendor app (Phase 13); stores use the vendor API until then. Not deployed.

### What was built
| Area | What exists |
|---|---|
| Checkout quote | `POST /checkout/quote` prices the customer's cart live (vendor discounts included), checks stock, quantity limits, store status and minimum order, and lists every store's fulfilment options with fee and ETA. Returns `placeable` + `issues` and a `quote_id` valid for 15 min |
| Delivery fees | From each store's own `vendor_delivery_settings`: flat, or base + per-km by PostGIS distance (rounded up to the minor unit), "free over" threshold, maximum distance. Pickup is free. Nothing is hardcoded |
| Place order | `POST /orders` (**`Idempotency-Key` required**) in one transaction: re-price and compare with the quote, reserve stock (rows locked in id order), write the parent order, **one vendor order per store**, items with name/price/discount snapshots, the address snapshot, status history and outbox events (`orders.order_placed`, `orders.vendor_order_placed`), then remove the ordered lines from the cart. A changed quote returns `409 QUOTE_EXPIRED / PRICE_CHANGED / STOCK_CHANGED` |
| Order numbers | `TB-YYMMDD-XXXXXX` (Kabul date; no I/L/O/U, easy to read out on the phone); vendor orders add `-1`, `-2` … |
| State machine | `placed → accepted → preparing → ready` (delivery) or `→ ready_for_pickup → picked_up → completed`; `placed → rejected / cancelled`; vendor cancellation after acceptance; `delivered/picked_up → return_requested → returned` (or back). The parent status is derived from its vendor orders. Every change is one transaction with an append-only history row and an outbox event; `orders.vendor_order_completed` is emitted for Stars, ratings and settlement later |
| Stock | Reserved at placement (held until the accept deadline + 10 min), **sold on accept**, released on reject / customer cancel / timeout, put back (`return` movement) when an accepted order is cancelled or a return is restocked |
| Timers | `orders:expire-unaccepted` (every minute): not accepted within 30 min → cancelled by the system, stock released. `orders:complete-due` (every 15 min): handed over + 72 h return window → completed |
| Pickup | Six-digit code per vendor order, derived from the app key (never stored in plain text); the customer sees it until pickup, the store confirms it; 5 wrong codes lock it |
| Returns & refunds | Customer asks within the window with a reason; the vendor accepts (optionally restocking) or declines. Accepting creates a **refund request** for the vendor order total (method `cash`, status `requested`). Approval and payout need the finance ledger (Phase 9) |
| Vendor API | `/vendor/businesses/{b}/orders` list (status/store filters) and detail with `allowed_actions`, and the transition endpoints. New abilities: `orders.view` and `orders.fulfil` (owner, manager, staff), `orders.cancel` (owner, manager: cancel after acceptance, decide returns). The delivery address is shown only to a store that delivers itself |
| Customer API | `/orders` list and detail (vendor orders, items, pickup code, history, cancellation, refunds, `can_cancel`, `can_request_return`, `return_deadline`), cancel before acceptance, request a return |
| Idempotency (shared) | `idempotent` middleware + `idempotency_keys`: same key + same body replays the stored response (`Idempotent-Replayed: true`), a different body is `422 IDEMPOTENCY_KEY_REUSED`, a request still running is `409 IDEMPOTENCY_IN_PROGRESS`; keys are per user and route, kept 24 h (`idempotency:prune`) |
| Database guarantees | CHECKs on every total; **commit-time triggers** make line totals add up to each vendor order and vendor orders to the parent order, and keep refunds ≤ the vendor order total; prices and amounts of a placed order cannot be updated (only status fields); items and history are append-only |
| New contracts | `Identity\AddressBook`, `Cart\CartLines`, `Vendor\FulfillmentQuotes`, `StockLedger::restock`, and order-snapshot fields on `Search\OfferListing`. Orders reads no other module's tables |

### Customer screens (website and app)
| Area | What exists |
|---|---|
| Checkout (web `/checkout`, app cart → Checkout) | Sign-in required (guests are sent to sign in and come back; the cart is kept). Choose a saved delivery address, add one, or pick up without an address. Each store shows its items and its ways to receive the order (store delivery, TolBazar delivery shown as "coming soon", pickup) with fee, ETA and distance, or why one is unavailable. Changing the address or a method asks the API for a new price; the quote is refreshed shortly before it expires. Totals, savings, **cash on delivery** with an explanation, an optional note. Every amount comes from the quote |
| Placing | One `Idempotency-Key` per quote (`checkout-<quote_id>`), so a retry after a lost response returns the same order. If prices or stock changed, the customer is told and the order is priced again |
| New address | Recipient, mobile, province, landmark and directions, optional street; the **location comes from the device** (browser geolocation / Android and iOS location permission, plugin `geolocator` 14.1.2). No maps provider until Phase 8 |
| Orders | List (newest first, paged) and order detail: one section per store with status, way of receiving and ETA, **pickup code**, store address and phone, items, totals, refunds, return deadline and progress history. Cancel a store's part before it is accepted (with a reason) or ask for a return within the window |
| Web security | New BFF routes (`/bff/addresses`, `/bff/checkout/quote`, `/bff/orders`, cancel, return) use the session cookie only; the browser never sees the API token. Order placement forces cash on delivery and requires a well-formed idempotency key |
| Wording | All new text in ps / fa / en (one catalogue for web and app); digits in Pashto/Dari; dates in Kabul time, Solar Hijri for ps/fa. The pickup code keeps Latin digits (it is read out to the store) |
| Demo data | `DemoCatalogSeeder` now gives two demo stores **labelled demo delivery settings** (Pamir Grocery flat AFN 50, free over AFN 3,000; Kabul Electronics AFN 50 + AFN 10/km), so checkout can be tried locally. Dev/test only |

### Exit criteria (measured 2026-12-05)
| Criterion | Result |
|---|---|
| Scenario 5: customer buys from three vendors | ✅ One checkout → one order with three vendor orders: vendor delivery with a flat fee, vendor delivery priced by distance, pickup. Totals add up; stock is held; the cart empties; each vendor sees only its own order (the others' are 404, even through their own business path); then accept, reject and a code-confirmed pickup, and completion after the return window |
| Concurrency on the last stock unit | ✅ Two **real processes** with separate database connections order the last unit at the same moment: exactly one order succeeds, the other gets `409 STOCK_CHANGED` after queuing behind the row lock; on hand 1, reserved 1, no oversell. Ran 4 times, passed every time (`tests/Concurrency`) |
| Scenario 22 (unauthorized access) | ✅ Other customers, other businesses, guests and customer tokens on vendor routes are refused; staff cannot cancel accepted orders |

### Test results (2026-12-05)
- Website: unit tests **77 passed** (tokens 10, i18n 14, api-client 28 incl. 5 new contracts recorded from the real API, ui 13, customer 12); typecheck clean; **end-to-end 18 passed** against the real API, including the new checkout test (guest is sent to sign in; a two-store order with a new address and device location, a delivery fee of AFN 50, switching methods, placing, the pickup code, cancelling the pickup part, the orders list).
- App: `flutter analyze` clean; **28 widget tests passed** (9 new: checkout with two stores and the idempotency key, a price change that re-quotes, guest sent to sign in, new address with device location, refused location permission, orders list → cancel with a reason, return request, ps and fa checkout at 320 px without overflow).
- Backend: **244 tests; 243 passed, 1 skipped** (the opt-in test against a real Meilisearch). 26 new: 9 checkout, 8 lifecycle, scenario 5, last-unit concurrency, problem catalogue, plus the module-boundary suite now in the default run. Pint passes. OpenAPI re-exported (16 new paths) and the web API types regenerated; api-client tests and web typecheck pass.

**Found while building:**
1. **The module-boundary (Arch) tests were not part of `php artisan test` or CI** (missing from `phpunit.xml`). Added; they pass with the new module.
2. No test checked that every error code has a ps/fa/en title. Added; all codes have titles.

### Decisions and deviations (please review)
1. **Cash on delivery only.** Online payment and wallets come with Phase 9 (`422 PAYMENT_METHOD_UNAVAILABLE`). No coupons and no Stars redemption yet (Phase 11; `stars_to_redeem` > 0 is refused).
2. **Platform delivery is shown as unavailable** (`NOT_YET_AVAILABLE`) until the delivery engine and its fee rules exist (Phase 8). Vendor delivery orders stop at `ready` in Phase 7; out-for-delivery, delivered and proof of delivery come in Phase 8.
3. **Commission is not snapshotted yet** (`commission_*` columns stay empty): there is no `commission_rules` table until Phase 9. Orders placed before then are test data.
4. **`POST /orders` takes `quote_id` + `payment_method` (+ `note`)**. The address and per-store methods are fixed by the quote (sent to `/checkout/quote`), so the totals the customer saw are exactly what is placed. The API doc's abridged example sent them again.
5. No pickup time slots yet: pickup is "when ready"; the customer sees the store address, phone and pickup instructions.
6. Vendor endpoints follow the existing business-scoped paths (`/vendor/businesses/{b}/orders/...`) rather than `/vendor/orders`.
7. **Timings are configuration, not business rules:** quote valid 15 min, accept within 30 min, return window 72 h, 5 pickup-code attempts (`ORDER_*` env).
8. A returned order's refund is for the whole vendor order; partial returns later. A fully returned order counts as "cancelled" in the parent status.
9. **Checkout requires an account.** Guests can browse and fill a cart; they sign in (SMS code) at checkout and the cart moves into the account.
10. The app's location comes from the **`geolocator`** plugin (location only while the app is in use; no background location).

### Needs the project owner
1. Confirm the **timings**: 30 minutes for a store to accept, 72-hour return window.
2. Confirm **cash on delivery only** until a payment provider is contracted (Phase 9).
3. **Native-speaker review of the new Pashto and Dari text** (checkout, addresses, orders, new error messages).
4. The iOS location-permission sentence is English only for now; Pashto/Dari versions need the iOS project's localisation files (added with the first iOS build, when signing is set up).
5. Review the results above and **approve Phase 7** (or request changes) before Phase 8 (delivery).

## P6. Phase 6 progress report: Customer web & mobile

**Status: approved 2026-12-05.** The backend (cart, wishlist), the **customer website** and the **Flutter customer app** are done. Not deployed (no VPS, no app-store accounts).

### What was built
| Area | What exists |
|---|---|
| Cart & wishlist API | Guest carts (hashed `X-Cart-Token`) and account carts, grouped by store with live prices, per-line issues (unavailable, insufficient stock, quantity limit), per-store minimum order, merge on sign-in, daily pruning of old guest carts; wishlist under `/me/wishlist` |
| Design tokens | `design/tokens.json` is the single source. A generator writes the Tailwind v4 theme (Tailwind's default palette removed, so only brand tokens exist), a typed TS module and `mobile/packages/ui/lib/src/tokens.g.dart`; a drift check fails CI if they are out of date. WCAG AA contrast of every text/background pair is a test |
| i18n | `web/packages/i18n`: ps (default), fa, en catalogues for every user-facing string, plural rules, Pashto/Dari digits, Asia/Kabul times with the Solar Hijri calendar for ps/fa, AFN formatting from integer minor units. A test keeps the three catalogues' keys identical |
| API client | `web/packages/api-client`: types generated from the backend OpenAPI spec and strict zod schemas, checked against **responses recorded from the real API** (contract tests) |
| UI package | `web/packages/ui`: buttons, product card and image (AVIF/WebP `srcset`, explicit size), price with discount, status badge (dot + text), empty/error/skeleton states, quantity stepper, category icons. A lint test bans physical-direction classes (`ml-`, `left-` …) and raw colours anywhere in the web apps |
| Customer website | `web/apps/customer` (Next.js 16): home, categories, search with filters and sort, product page (offers from several stores, gallery, sale end date), storefront, cart, wishlist, account, SMS sign-in, in **ps / fa / en** with RTL. Language from URL → saved choice → `Accept-Language` → ps. Catalogue pages are cached and refreshed every 60 s |
| Session security (ADR-11) | The browser never sees an API token. A same-origin BFF (`/bff/*`) keeps the Sanctum token and guest cart token in **HttpOnly `__Host-` cookies**, refuses cross-site writes (Origin check) and forwards the client IP |
| Fonts | Self-hosted Vazirmatn and Inter, subset by `unicode-range`. **Vazirmatn has no Afghani sign ؋**, so an 800-byte subset of Noto Sans Arabic (OFL) supplies only that glyph; a test checks glyph coverage |
| Flutter design system | `mobile/packages/ui` (`tolbazar_ui`): generated tokens, Material theme (Vazirmatn + ؋ fallback, line-height 1.7 for ps/fa), Pashto/Dari digits, **Kabul-time Solar Hijri dates and AFN formatting that match the website byte for byte** (tested against ICU output), product card, price, status badge, quantity stepper, empty state. A test bans `left`/`right` layout and raw colours in all mobile code |
| Flutter customer app | `mobile/apps/customer`: home, search (sort, in-stock, category), product (offers from several stores, sale end, add to cart, save), storefront, cart (per store, issues, minimum-order shortfall, checkout disabled until Phase 7), wishlist, SMS sign-in with guest-cart merge, account with language switch; ps / fa / en. **Its ps/fa/en text is generated from the web catalogues** (one source of truth). Tokens are kept in the platform keystore; release builds are HTTPS-only |

### Exit criteria (measured 2026-12-03)
| Criterion | Result |
|---|---|
| Lighthouse mobile performance ≥ 85, throttled 3G | ✅ **home 95, product page 93** (median of 3; 300 ms RTT, 700 kbps, 4× CPU; LCP 1.5 s / 2.4 s, CLS 0). `pnpm lighthouse` |
| RTL visual tests | ✅ Playwright, Pixel 7: `dir`/`lang`, no horizontal overflow on every page, Arabic-script line-height 1.7, fonts loaded, wordmark side, screenshot baselines for home and product in ps / fa / en |
| Flutter widget tests | ✅ **48 passing**: design system 29 (theme, RTL mirroring, dates vs ICU, money vs the website), customer app 19 (every tab in ps/fa/en at 412 and 320 px without overflow, search, product → guest cart, cart minimum order, sign-in with wrong/right code and cart merge, sign-out offline, language switch, offline errors), against responses recorded from the real API |

### Test results (2026-12-03)
- Backend: **218 passed, 0 failed** (with real Meilisearch). Pint passes. OpenAPI unchanged since the cart export.
- Web: tokens 10, i18n 13, api-client 21, ui 13, customer app 12 unit tests (**69 passed**); typecheck clean; **16/16 Playwright end-to-end tests** (RTL and visual per locale; guest cart; SMS sign-in with a wrong then right code, cart merge, wishlist, sign-out; cross-site BFF write refused; tokens not readable by JavaScript).
- Edge Nginx smoke test with a stand-in upstream: **28/28**, incl. the new site-origin `/storage/media/` route.
- Flutter: `tolbazar_ui` **29 passed**, customer app **19 passed**, `flutter analyze` clean on both. **Not verified here:** an Android/iOS build (no Android SDK or Xcode in this environment). The new `mobile` CI workflow builds a debug APK.

**Bugs found while testing (all fixed, each with a regression test):**
1. **Rate limits leaked across routes.** Every unnamed `throttle:N,M` shared one counter per client, so browsing could lock a user out of the cart or OTP. Each limiter now has its own key.
2. `search:reindex` failed on a second run (Meilisearch index create/delete are asynchronous).
3. Behind a proxy, the API saw the proxy's IP. `TRUSTED_PROXIES` added.
4. The production session cookie was not cleared at sign-out (`__Host-` cookies must be cleared with `Secure`).
5. The locale redirect caught `/storage/media/` image URLs.
6. Lighthouse 81 → 95 on home: deal images were lazy-loaded above the fold. Product page 81 → 93: the main photo now preloads from `<head>`, and the 6 KB stylesheet is inlined (one 3G round trip saved).
7. Pashto dates on the website showed a stray Latin era marker ("AP ۱۴۰۵ …", from ICU); removed.
8. Flutter: Pashto had no Cupertino (iOS menu) strings, so the app failed to localize; product cards overflowed with long Pashto names (fixed-height grid); the filter bar overflowed on narrow phones; parallel loads hid the "offline" message behind a generic error.

### Decisions and deviations (please review)
1. **danger colour darkened to #D03F3F** (was #D64545) so white text on it passes WCAG AA; chips on `primary-soft` use the `text` colour; status badges are a dot plus a text label (DESIGN_SYSTEM.md §3).
2. **Product photos load from the site's own origin** (`MEDIA_URL=https://tolbazar.com/storage/media`, edge route added) instead of `api.tolbazar.com`.
3. **Lighthouse uses DevTools throttling.** The default "simulate" mode reported 80 for the product page against the local server (simulated LCP 5.0 s vs 2.4 s measured), a known limitation when every request finishes before first paint. Both modes are in the script.
4. **Checkout is not in Phase 6.** The cart shows a disabled "checkout soon" button (Phase 7).
5. Demo catalogue for development and tests: `DemoCatalogSeeder`, **labelled DEMO DATA, refuses production**, with flat-colour placeholder images (not product photos).
6. Product images are served as the API's own WebP/AVIF renditions (Next image optimisation off), so no second resizing pipeline runs on the VPS.
7. **Mobile app id `com.tolbazar.customer`**; launcher name "ټول بازار" (ps/fa) / "TolBazar" (en).
8. iOS copy/paste menus in Pashto use the **Dari** strings (Flutter has none for Pashto).
9. English in the app uses the platform font (Roboto / San Francisco) until an Inter TTF is added; Pashto and Dari use Vazirmatn as on the web.
10. The app shows money as the API formats it; only the "add X more" amount is formatted on the device, with the same rules as the website.

### Needs the project owner
1. **Native-speaker review** of the Pashto and Dari UI text (`web/packages/i18n/messages/{ps,fa}.json`).
2. Approve the **danger colour change** (#D64545 → #D03F3F) and the other proposed colours (pending orange, accessible grey).
3. **Logo files** (the header uses the text wordmark "ټول بازار" until then) and an **app icon** (the Flutter default icon is still in place).
4. For store releases later: Google Play and Apple developer accounts, and signing keys (never in git).
5. Review the results above and **approve Phase 6** (or request changes) before Phase 7 (checkout, orders, payments).

## P5. Phase 5 progress report: Catalog & Inventory

**Status: approved 2026-12-03.** Not deployed (no VPS). Images use the VPS disk, as decided on 2026-12-03.

### What was built
| Area | What exists |
|---|---|
| Categories | The **13 categories from the brief** are seeded (ps/fa/en names, icon, vertical). Admins with `categories.manage` (admin_super, admin_ops) create subcategories (max 3 levels, no cycles), rename, reorder, set a default commission (basis points, stored as data for Phase 9) and deactivate. Categories are never deleted. Public tree `GET /categories` (ETag) and `GET /categories/{slug}` with breadcrumb and attributes |
| Category attributes | Typed attributes per category (text, number, select, multiselect, yes/no; unit; required; filterable), **inherited by subcategories**. Product values are validated against them |
| Products | Vendor CRUD under `/vendor/businesses/{b}/products`: translatable name/description, brand, condition, attributes, unique slug per business, soft delete. Variants (SKU, attributes such as colour/size, barcode, weight; one default). **Workflow:** draft → submit → admin approves / rejects with reason (`products.review`: admin_super, admin_ops, admin_moderator). Submitting lists what is missing (business approved, active category, variant, photo, required attributes). Changing reviewed content or photos of an approved product sends it back to review and takes it off sale meanwhile. Review history is append-only |
| Photos | JPEG/PNG/WebP ≤ 8 MB, 300 px to 40 MP (checked **before** decoding). Re-encoded to WebP in 320 / 800 / 1600 px, so **EXIF/GPS never reaches the public disk**; EXIF rotation applied first. Max 10 per product. Stored on the configurable `media` disk |
| Offers & prices | An offer is one variant sold at one store: price and optional compare-at price in **integer minor units** (no floats), active flag, max per order. **Composite foreign keys make an offer with another business's store, product or variant impossible in the database** |
| Stock | Per offer: on hand, reserved, low-stock threshold, "don't track" for made-to-order items. Vendor endpoints: receive, return, damage, signed adjust, stock-take (`set_on_hand`), optimistic `expected_version`, low-stock filter, movement history |
| Stock invariants (DB-enforced) | `on_hand ≥ 0`, `reserved ≥ 0`, `reserved ≤ on_hand` (CHECKs); **`on_hand` can only change by inserting an `inventory_movements` row** (trigger applies it and records `on_hand_after`; direct updates are refused); movements are append-only and their sign must match their type |
| Reservations | `StockLedger` contract for Phase 7 checkout: reserve many lines all-or-nothing (locks in id order), commit (becomes a sale), release, expire (`inventory:expire-reservations`, every minute). Idempotent commit/release |
| Discounts | Vendor-funded: whole business, store, category (incl. subcategories), product or variant; percent (basis points) or fixed; start/end; max uses; active flag. **One best discount per offer, never stacked**; percent rounds down to the minor unit; price never below 0. Computed with brick/money |
| Search | Meilisearch driver (production), PostgreSQL full-text fallback driver, in-memory driver for tests only (refused in production). One result per store + product. Filters: text, category (incl. subcategories), province, store, price range (discounted price), in stock, condition; sorts: relevance, price, newest. Typo-tolerant. Kept fresh from **outbox events** (product, offer, stock availability, discount, store and business status changes) and `search:refresh-discounts` (discounts that start/end on their own). `search:reindex` rebuilds into a temporary index and swaps it in, with no empty window |
| Public catalog | `GET /products`, `GET /products/{uuid}` (content + all offers, cheapest in-stock first), `GET /stores/{slug}/products`. **Visibility is one rule in one place** (the `search_offers` view): offer, variant and product live, store active, business approved. Results are always re-read from live data, so anything hidden since the last index update never shows. Exact stock is not exposed, only a "few left" hint |
| Module boundaries | New modules `Catalog`, `Inventory`, `Search`. Cross-module access goes only through contracts: `Vendor\Contracts\VendorTenancy`, `Catalog\Contracts\ProductCatalog`, `Inventory\Contracts\{StockLedger, OfferPricing}`. The arch test passes |

### Test results (2026-12-03, PostgreSQL 16.4 + PostGIS, Meilisearch 1.11)
**208 passed, 0 failed (3,551 assertions)** with Meilisearch configured. Without `MEILISEARCH_TEST_HOST` the real-Meilisearch test is skipped (207 passed, 1 skipped). CI now starts a Meilisearch service, so it runs there. Pint passes. OpenAPI regenerated (69 paths).

| Suite | Covers |
|---|---|
| `Catalog/ProductTest` | **Scenario 4** end to end: create product with two variants → submit refused without photo → upload photo (WebP renditions verified byte-level, 320 px) → submit → admin queue → approve → offer with stock → outbox → found by search in en and fa, by category, product page with offer. Plus: re-review and de-listing on content change, edit lock during review, rejection needs reason, required/unknown/invalid attributes, bad images (PDF named .jpg, too small) store nothing, role matrix, archive/restore/delete rules, append-only approvals |
| `Inventory/StockInvariantTest` | **Stock invariants**: direct `on_hand` writes, negative stock, reserved > on hand, wrong-sign movements all refused by PostgreSQL; ledger append-only; reserve/commit/release incl. idempotency; all-or-nothing multi-line reservations; expiry; and a **300-step randomized sequence** checking after every step that `on_hand = Σ movements`, `reserved = Σ active reservations` and `0 ≤ reserved ≤ on_hand` |
| `Inventory/OfferAndDiscountTest` | Offer creation and duplicate guard, stock endpoint incl. version conflict and movement history, integer-only prices, compare-at rule, another business's variant refused (API and DB), closed store, best-discount selection and rounding, scheduling and deactivation, discount validation, staff read-only |
| `Catalog/CatalogTenantIsolationTest` | **Rule 8**: all **26** new vendor routes return 404 for another business's products, variants, images, offers, stock and discounts, including mixed IDs; nothing of the other business changes |
| `Catalog/CategoryTest` | 13 seeds and order, ps default, ETag; subcategories, depth and cycle limits, inherited attributes, deactivation hides the subtree, audit; permission checks |
| `Search/BrowseTest` | Filters, sorts, pagination; paused store / suspended business / stale index never shown; re-index on stock-out and discount; PostgreSQL fallback engine (incl. Pashto and an injection-looking query); exact Meilisearch requests (faked HTTP); and a **real Meilisearch** round trip (rebuild + swap, typo tolerance, filters, sort) |

**Also verified by hand** as the least-privilege `tolbazar_app` role, with the real Meilisearch container: product and offer created through the services, a direct `on_hand` update refused (42501), outbox dispatched to the index, then via `php artisan serve`: `GET /products?q=green tea`, a Pashto query returning `د ازموینې چای` at `؋ ۱۵۰`, and the product page. `tolbazar_app` has DML on all new tables and `SELECT` on the view; no DDL.

**Bugs found while testing:** the inventory insert guard compared against a missing old row; empty attribute objects were stored as JSON arrays (fixed with a `JsonObject` cast); the PDF-as-image and stale-index cases behaved correctly only after the fixes listed in the tests.

### Decisions and deviations (please review)
1. **AVIF is generated only when the PHP build supports it.** This development PHP's GD has WebP but no AVIF. The code adds AVIF automatically when available; the production PHP image should be built with libavif. WebP alone covers all current browsers and Android.
2. The **original upload is not kept**, only the re-encoded renditions (largest 1600 px). This is what removes location metadata from vendors' phone photos.
3. Discounts gained a **`business`** scope (whole shop). Percent values are basis points. `max_uses` is counted once orders exist (Phase 7).
4. **Coupons and wishlists move to Phases 7 and 6** (checkout and the customer app), where they are used. Their tables are designed in `DATABASE_SCHEMA.md`.
5. `categories.attribute_schema` is replaced by the `product_attributes` table (inherited down the tree).
6. Reservations reference their owner generically (`reference_type` / `reference_id`) until the checkout and order tables exist (Phase 7).
7. Stock changes are for owners and managers; staff can view. Allowing store-assigned staff to receive stock can be added later.
8. Search shows the **discounted** price and filters on it (Meilisearch). The PostgreSQL fallback filters and sorts on the base price. The index may lag up to one minute (outbox schedule), but listings are always rebuilt from live data.
9. A public product page returns 404 unless at least one active store of an approved business sells it.
10. Limits (adjustable): 10 photos and 100 variants per product, 8 MB per photo, search page size ≤ 60, first 200 pages.

### Needs the project owner
1. Review the decisions above and **approve Phase 5** (or request changes) before Phase 6 (customer web & mobile).
2. **Native-speaker review** of the 13 category names and the new problem titles (`backend/lang/{ps,fa}/problems.php`, category seeds in the Catalog migration).
3. Before real vendors upload: add the `media` (product photos) and `documents` volumes to the backup job (`BACKUP_RECOVERY.md`).
4. Still open: SMS provider, VPS/DNS, off-site backup storage.

## P4. Phase 4 progress report: Vendor & Store Management

**Status: approved 2026-12-03.** Not deployed (no VPS).

### What was built
| Area | What exists |
|---|---|
| Vendor onboarding | A person signs in to the vendor app, sets a password and applies. The business starts as `draft`. They upload verification documents and submit (`pending_review`). Admin approves, or rejects with a reason (they can fix and resubmit). Admin can also suspend and reinstate. Legal details lock during review and after approval. Max 3 open applications per owner |
| Documents | PDF/JPEG/PNG/WebP ≤ 10 MB. The **type is detected from the file content**, not the name. Stored privately with a SHA-256. Admins review each document and their views are audited |
| Team | Roles owner / manager / staff. Owners invite by phone; managers can invite staff only. The invitee gets an SMS and must **accept**. Managers must have a password to accept. Removing a member removes their store assignments |
| Vendor-app login | Staff and applicants: SMS code. **Owners and managers: password + second factor** (SMS code, or TOTP if enrolled). This follows SECURITY_POLICY. Identity stays independent via an `AppLoginGuard` contract |
| Stores (branches) | Name in ps/fa/en, slug, phone, province, address, map pin, pickup / platform-delivery flags, minimum order, prep time. Status draft / active / paused / closed. **To go active:** business approved + hours for all 7 days + at least one fulfilment method; the error lists what is missing |
| Hours | Afghan week (0 = Saturday … 6 = Friday); closed days; open past midnight |
| Vendor delivery settings | Flat fee, or base + per-km; optional free-over threshold; radius; time window. Validated by the API and by DB CHECKs. These are the vendor's own fee rules, stored as data (rule 5) |
| Store staff | Members assigned per store (manager / cashier / packer). **Composite foreign keys make assigning another business's member impossible in the database** |
| Storefront | `GET /stores/{slug}` shows only an active store of an approved business, with no private business data |
| Admin | Review queue, details, approve / reject / suspend / reinstate, document review and download. Needs the `businesses.review` permission (admin_super, admin_ops). Every action is audited and published as an outbox event |
| Shared | Localized money display via brick/money (e.g. `؋ ۱٬۱۰۰` in ps/fa), translatable-field helper and rule; phone helpers moved to the kernel so modules don't reach into Identity |

### Test results (2026-12-03, PostgreSQL 16.4 + PostGIS)
**150 passed, 0 failed (687 assertions)**. This is the 110 Phase 3 tests plus 40 new ones. Pint passes. The OpenAPI spec is regenerated (41 paths).

| Suite | Covers |
|---|---|
| `VendorOnboardingTest` | **Scenario 2** end-to-end: SMS sign-in → password → apply → document → submit → admin queue → document view → approve → event + audit. Plus: reject with reason → fix → resubmit; status machine (no approving drafts or suspended businesses, etc.); admin permission (admin_support refused, customer token refused); a PHP file named `.pdf` rejected; owners refused SMS-only login, then password + SMS works; per-owner limit; tax number encrypted at rest |
| `StoreTest` | **Scenario 3**: create store → hidden publicly → activation blocked with the exact missing items → hours → active → public storefront without private data → hidden again when the business is suspended. Plus: fulfilment requirement, delivery-fee validation (API and DB CHECK), slug/location/translation/hours validation, closed stores stay closed |
| `TenantIsolationTest` | **Rule 8 / scenario 22**: all 21 business-scoped routes return **404** to another vendor; mixed IDs (my business + their store/document/member) → 404; DB rejects cross-business store staff under both forged variants; guests 401, customer tokens 403, pending invitees 404; role matrix (staff, manager limits); invitation consent flow; store staff assignment |

**Also verified by hand:** through `php artisan serve` as the least-privilege **`tolbazar_app`** DB role: vendor-app sign-in → set password → apply → upload a PDF → submit → create a store. The DB check confirmed `tolbazar_app` has DML on all new tables and no DDL rights.

**Bugs found while testing:** delivery settings failed to save (mass-assignment), and a new document's status came back empty until reloaded. Laravel's `UploadedFile::fake()` takes the MIME type from the file name, which would have hidden a content-check bug; tests now use real temporary files.

### Decisions and deviations (please review)
1. Vendor endpoints are **nested under `/vendor/businesses/{b}/…`**, including stores, instead of `/vendor/stores/{s}`. The business in the path makes tenant scoping explicit.
2. **Vendor-owned drivers move to Phase 8** with delivery assignment. The roadmap lists them under Delivery; the Phase 1 API table had put them in 3.2.
3. Applying needs a **password** on the account, because owners must sign in with password + code. Applying is done from the vendor app.
4. Businesses have **no slug**; public pages use store slugs. Store category, logo and banner arrive with the catalog and object storage (Phase 5).
5. Vendor delivery fees: `flat` and `by_distance` now; `by_zone` waits for delivery zones (Phase 8).
6. Documents are kept on the VPS's private disk until an object-storage provider is chosen (question 7). They **must be added to the backup job** before real vendors upload (`BACKUP_RECOVERY.md`).
7. Limits: 3 open businesses per owner, 50 stores and 50 members per business, 20 documents per business. These are adjustable.

### Needs the project owner
1. Review the decisions above and **approve Phase 4** (or request changes) before Phase 5 (catalog & inventory).
2. **Object storage** choice (question 7): needed for product images in Phase 5.
3. Still open: SMS provider, native-speaker review of ps/fa strings (new: `backend/lang/{ps,fa}/vendor.php` and problem titles).

## P3. Phase 3 progress report: Backend & Authentication

**Status: done locally; waiting for owner review.** Nothing is deployed (no VPS yet). OTP codes are not sent as real SMS yet: no provider is chosen (question 6).

### What was built (`backend/`, Laravel 13 on PHP 8.3)

| Area | What exists |
|---|---|
| Module layout | `app/Modules/{Shared,Geography,Identity}`, each with its own routes, migrations, contracts and service provider. An architecture test fails the build if a module reaches into another module's internals |
| Shared kernel | RFC 9457 `problem+json` errors with stable codes and titles in ps/fa/en; validation errors returned as codes (`{"phone":["PHONE_INVALID"]}`); request id (UUIDv7) in `X-Request-Id` and `trace_id`; `Accept-Language` → `ps-AF` (default) / `fa-AF` / `en` with `Content-Language`; UUIDv7 public ids (internal ids never serialized); append-only, monthly-partitioned `audit_logs` with secret redaction; transactional **outbox** + idempotent consumers (`processed_events`); SMS abstraction |
| Identity | Phone + SMS-code login/registration; per-device Sanctum tokens whose single ability is fixed by app (`customer:*`, `driver:*`, `admin:*`) with per-app lifetime (60 d mobile, 30 d web, 12 h admin); device sessions (list / revoke one / log out all); suspended or deleted users lose access immediately; profile + preferred language; phone change verified on the new number; FCM push-token registration; delivery addresses (map pin inside Afghanistan + required landmark + province); global roles (spatie); admin login = password + TOTP with replay protection; `identity:create-admin` CLI bootstrap |
| Geography | 34 provinces (ISO 3166-2:AF codes; ps/fa/en names) with a cached, ETag-enabled `GET /geo/provinces` |
| API spec | OpenAPI 3.1 generated from code: `backend/openapi/openapi.json` (15 paths). CI fails if it is stale |
| CI | `.github/workflows/backend.yml`: Pint style, Pest on PostGIS 16 + Redis, OpenAPI drift check. ⚠️ Not yet run on GitHub (see the PR/Actions sync issue in §P2) |

### OTP / login security controls (each one has a test)
- Codes are 6 digits, valid 5 minutes, and stored only as an HMAC; the plaintext is never in the database.
- At most 5 wrong attempts per code. The counter is committed even on failure. Then the code is dead, even the right one.
- A code works once, and a new code cancels the previous one.
- Limits: 60 s resend cooldown, 5 codes/phone/hour, 20 codes/IP/hour, 60 verifications/IP/hour; `429` + `Retry-After`.
- The request response is identical for registered and unknown numbers, so accounts can't be enumerated.
- The admin app can't be reached through SMS login; driver-app login needs the `platform_driver` role.
- Admin password guessing is limited to 10/hour per login+IP. The error is the same for a wrong password, an unknown user and a non-admin.
- The `log` and `array` SMS drivers (dev/test only) **refuse to start when `APP_ENV=production`**.

### Test results (run 2026-12-03, PostgreSQL 16.4 + PostGIS, `php artisan test`)
**110 passed, 0 failed (451 assertions)**. Pint style check passes.

| Suite | Covers |
|---|---|
| `OtpRegistrationTest` | **Scenario 1**: register + verify phone, outbox event and audit row written, UUIDv7, 8 number formats incl. Persian/Arabic digits, invalid numbers, hashed storage, no enumeration, wrong/expired/reused/superseded codes, cooldown, phone and IP caps, suspended user, driver role, admin app blocked, localized titles and SMS |
| `AuthorizationTest` | **Scenario 22 (identity endpoints)**: 12 protected endpoints → 401; another user's address (read/update/delete) and session → **404**; malformed ids → 404 not 500; wrong-app token → 403 `TOKEN_ABILITY_MISSING`; suspended, deleted, expired, logged-out tokens refused; no ids or secrets in `/me` |
| `ProfileAndAddressTest` | profile, addresses (default handling, Afghanistan bounds, province, landmark, 20-address cap), phone change (login code can't be reused for it), push tokens, provinces + ETag |
| `AdminLoginTest` | password + TOTP, admin-only 12 h token, identical errors, rate limit, missing 2FA enrolment, wrong-code limit, TOTP replay and challenge reuse rejected, CLI bootstrap (secret encrypted at rest) |
| `KernelTest` | outbox exactly-once with re-delivery, retry then failed state, audit UPDATE/DELETE blocked by the DB, monthly partition routing, 404/405/500 problem bodies with no internal details, request id = trace_id |
| Unit / Arch | locale negotiation, phone normalisation, SMS driver refusal in production, outbox outside a transaction refused, module boundaries, no debug calls, no `env()` outside config |

**Also verified by hand:** the full flow (request code → read it from the dev SMS log → verify → create address → logout) through `php artisan serve` while connected as the least-privilege **`tolbazar_app`** role (DML only). It works without DDL rights.

**Also verified (Redis queue):** an OTP request queues `SendSmsJob` on the Redis `sms` queue without sending inline; `php artisan queue:work redis --queue=sms` then delivered it, to the dev log driver. Deploy note: the worker must listen on `sms` as well as `default`.

**Bugs found while testing:**
1. Profiles were created without `user_id`: the field isn't mass-assignable.
2. Laravel turned Sanctum's missing-ability error into a generic 403. The renderer now unwraps it to `TOKEN_ABILITY_MISSING`.
3. The test client reused the authenticated user across requests, which hid cross-user checks. The base `TestCase` now resets guards per request, and those tests now really prove 404s.
4. The audit-partition job was scheduled under the DML-only role and would fail on the server. It now runs in the deploy step, 12 months ahead.

### Decisions and deviations from the Phase 1 docs (please review)
1. **Vendor roles are not in spatie.** `vendor_owner/manager/staff/driver` will live in `business_members` (Phase 4), so a person can hold different roles in different businesses. spatie holds only global roles.
2. `register` is an alias of `login`: one code flow, and the account is created on first verification. This avoids leaking which numbers are registered.
3. Added `POST /auth/two-factor/verify`, `POST /auth/logout-all`, `POST /me/phone/otp`, `POST /me/phone`. Phone numbers are limited to **Afghan mobiles (+93 7…)**.
4. Staff password login is **admin-only for now**. Vendor owner/manager password + OTP arrives with business memberships in Phase 4.
5. Addresses store **province only**. District/neighbourhood tables exist but are empty until a trustworthy district list is supplied or sourced.
6. Device "last seen" comes from the token's `last_used_at` instead of a separate column.
7. KYC upload (`/me/verifications`) moves to Phase 5, together with object storage.
8. The spec file is `openapi.json` (OpenAPI 3.1), not YAML.

### Needs the project owner
1. **SMS provider** (question 6). Without it, OTP works only with the dev log driver. Production refuses to start without a real one.
2. **Native-speaker review** of Pashto/Dari strings: `backend/lang/{ps,fa}/*.php` and province names. Machine-quality drafts need checking before launch.
3. Review the decisions above, then **approve Phase 3** or request changes.

### Not done in Phase 3 (honest list)
- No real SMS sending (blocked on the provider).
- Not run on GitHub Actions yet.
- No load testing; that is Phase 14.

## P2. Phase 2 progress report: Namecheap VPS & Infrastructure

**Status: IN PROGRESS. Every server-independent deliverable is built and tested. The on-server steps are blocked on access.**

### Done and verified locally (2026-12-01)

| Deliverable | Files | Verification |
|---|---|---|
| Read-only VPS inspection | `infra/scripts/vps-inspect.sh` | ran on Ubuntu 24.04; all 13 sections produced; no changes |
| Server hardening (dry-run by default) | `infra/scripts/vps-harden.sh` | shellcheck clean. Dry run produced a 35-action plan and **modified 0 files**. ⚠️ `--apply` can only be verified on the real VPS (this container has no systemd) |
| Data stack (PostgreSQL 16 + PostGIS, Redis 7.2, Meilisearch 1.11) | `infra/compose/stack/`, `infra/scripts/stack.sh` | all services healthy; 17 security checks passed (below) |
| Edge Nginx (5 prod + 4 staging hosts) | `infra/compose/edge/`, `infra/scripts/edge.sh` | `nginx -t` ok; **30/30 smoke checks** (`infra/tests/edge-smoke.sh`) |
| Let's Encrypt issue/renew | `infra/scripts/tls-issue.sh`, `infra/systemd/tolbazar-certbot-renew.*` | ⚠️ not run: needs public DNS pointing at the VPS |
| Encrypted off-site backups + restore drill | `infra/backup/`, `infra/systemd/tolbazar-backup@.*` | backup → restore round trip passed; restored data md5-identical; tamper / wrong-key / private-key-on-server cases all rejected |
| CI | `.github/workflows/infra.yml` | YAML and Compose configs validate locally. ⚠️ first GitHub run is pending push |
| Runbooks | `NAMECHEAP_DEPLOYMENT.md`, `BACKUP_RECOVERY.md` | none |

**Stack security checks (all PASS):**
- Required extensions are installed.
- The app role can read and write data but **cannot create or drop tables**.
- The read-only role cannot write.
- Wrong passwords are rejected over the network **and** on in-container loopback.
- Redis rejects unauthenticated commands, uses `noeviction` and AOF.
- The data network is `internal` with no internet route.
- Meilisearch requires its master key.

**Edge checks (30/30 PASS):**
- HTTP→HTTPS redirects preserve the path; ACME challenges are reachable.
- Honest 503 "coming soon" for undeployed apps; RFC 9457 JSON on the API.
- HSTS, nosniff, frame-deny and request-id headers present; Nginx version hidden.
- `noindex` on vendor, admin and staging; the public site stays indexable.
- `www`→apex redirect; unknown hosts get their TLS handshake refused.
- Staging web needs basic auth; the staging API needs `X-Staging-Key`.
- OTP endpoint returns 429 after its burst.
- Routing reaches a live upstream with request-id forwarding, and falls back to 503 when the upstream disappears.

**Bugs found and fixed while testing:**
1. The official PostgreSQL image trusts all loopback connections. `pg_hba` now requires passwords for every role except `postgres` on the local socket.
2. A duplicate `proxy_read_timeout` stopped Nginx from starting.
3. Error pages dropped the `noindex` header (Nginx `add_header` inheritance). Moved it to a host map.
4. The restore drill compared against a database pre-populated by the image's init. It now restores into a clean `template0` database.

### Decisions made in Phase 2
- **One edge Nginx + one Compose project per environment** (`tolbazar-prod`, `tolbazar-staging`). Only Nginx publishes ports.
- **Staging is protected:**
  - web apps by basic auth
  - the API by an `X-Staging-Key` header, because basic auth would clash with Bearer tokens
- **Least-privilege DB roles:** `tolbazar_owner` (migrations), `tolbazar_app` (DML only, 30 s statement timeout), `tolbazar_readonly`.
- **Redis uses `noeviction`:** evicting keys would silently drop queued jobs.
- **Backups:**
  - every 6 h, `age`-encrypted with a public key only; the private key stays off the server
  - off-site via `rclone`; 35-day retention
  - **WAL/PITR (RPO ≤ 5 min) is a Phase 9 entry criterion** before live payments
- **DNS cut-over is staged.** API, dashboard and staging subdomains first. The apex and `www` keep the Netlify page until the customer site exists.
- **Edge certificates:** a self-signed placeholder, generated on the host, lets Nginx start before Let's Encrypt issuance; the stock `nginx` image is kept.

### Blocked: needs project owner
1. **VPS access:**
   - Run `infra/scripts/vps-inspect.sh` (read-only) and send the output, **or**
   - add the dev team's SSH public key to the server.
2. **DNS access:** where are tolbazar.com's nameservers managed (Namecheap, Netlify, other)?
3. **Off-site backup storage:** choose an S3-compatible provider in a different company and region from the VPS, with object lock/versioning.
4. **Backup encryption key:** generate it on your laptop (`age-keygen`) and keep 2 offline copies (see `BACKUP_RECOVERY.md` §4).
5. **Let's Encrypt contact e-mail** for expiry notices.

### Remaining Phase 2 steps once unblocked
- Inspect, then harden (`--apply`) and confirm deploy-user SSH login.
- Bring up the prod and staging stacks, then the edge.
- Add DNS records for the subdomains and issue staging/prod certificates (prod once DNS allows).
- Enable the backup and renewal timers.
- Run the first off-site backup and the first restore drill against real storage.
- Run `edge-smoke.sh` against the VPS IP with `INSECURE=0`.
- Then the Phase 2 completion report → owner approval → Phase 3.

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
4. **Proposed colours** for pending (orange #E8912D), danger (red #D03F3F, darkened from #D64545 for AA contrast) and the accessible grey #6E6E6E: approve or supply alternatives.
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
| 1 | Project owner (chat approval; PR #1 open, not yet merged) | 2026-12-01 |
| 2 | *paused: no VPS yet (owner, 2026-12-03)* | none |
| 3 (start) | Project owner approved starting Phase 3 locally while Phase 2 is paused | 2026-12-03 |
| 3 | Project owner (chat: "Approve, start Phase 4"), accepting the Phase 3 decisions/deviations listed in §P3 | 2026-12-03 |
| 4 (start) | Same approval | 2026-12-03 |
| 4 | Project owner (chat: "Approve, start Phase 5"), accepting the Phase 4 decisions in §P4 | 2026-12-03 |
| 5 (start) | Same approval. Storage decision: **VPS disk for now**, S3-compatible later by configuration | 2026-12-03 |
| 5 | Project owner (chat: "Approve, start Phase 6"), accepting the Phase 5 decisions in §P5 | 2026-12-03 |
| 6 (start) | Same approval | 2026-12-03 |
| 6 | Project owner (chat: "Approve, start Phase 7"), accepting the Phase 6 decisions in §P6 | 2026-12-05 |
| 7 (start) | Same approval | 2026-12-05 |
| 7 | Project owner (chat: "Approve, start Phase 8"), accepting the §P7 defaults: 30 min accept window, 72 h return window, cash on delivery only. PR #3 merged | 2026-12-07 |
| 8 (start) | Same approval; maps provider: OpenStreetMap (owner's choice, per ADR-12) | 2026-12-07 |
| 8 | Project owner (chat: "Approve, start Phase 9 (cash only)"), keeping the §P8 dispatch defaults; pilot zones/fees and the tile provider stay open | 2026-12-07 |
| 9 (start) | Same approval: build Phase 9 without a payment provider (cash on delivery and pickup only) | 2026-12-07 |
| 9 | Project owner (chat: "Approve, start Phase 10"; PR #4 merged), keeping pilot commission rates and the 5 000 AFN refund threshold open | 2026-12-07 |
| 10 (start) | Same approval | 2026-12-07 |
| 10 | Project owner (chat: "Approve continue"), accepting the §P10 decisions and defaults as built (website-only listing for now); the auction commission rate, native-speaker review and the home visual baselines stay open | 2026-12-08 |
| 11 (start) | Same approval. Reward economics (earning rates, expiry, reward catalogue) are **not** decided: they live in admin-approved `star_rules` / reward items, none active until the owner sets them | 2026-12-08 |
