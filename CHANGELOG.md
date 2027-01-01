# Changelog

All notable changes to this project are documented here. Format: [Keep a Changelog](https://keepachangelog.com/).

## [Unreleased]

### Changed — Phase 15 (Production deployment), started 2026-12-13
- Phase 14 approved by the owner. Load-test p95 targets agreed: search 300 ms, checkout 800 ms, bidding 300 ms (`loadtest/report.py`).
- Roadmap: the vendor website is part of Phase 15 (owner decision 2026-12-13; no phase had delivered vendor screens). The vendor Flutter app follows after the pilot.

### Added — Phase 15, production containers and deploys
- `GET /api/v1/health`: database and Redis check for health checks and uptime monitors (200 `ok` / 503 `fail`, never the reason, never cached).
- Images: `backend/Dockerfile` (`api`: php-fpm as www-data, production PHP settings, entrypoint that checks required settings and caches config, routes and events; `api-http`: unprivileged nginx in front of it) and `web/Dockerfile` (one Next.js standalone image per site, `APP=customer|vendor|admin`).
- `infra/compose/stack/compose.yml`: `php`, `api-http`, `queue`, `scheduler`, `web-customer`, `web-vendor`, `web-admin` (profile `app`), the `storage` volume, internal `fpm` network and an `egress` network for the queue worker. Fixed `APP_SUBNET` / `FPM_SUBNET` (created by `stack.sh` and `edge.sh`) are the trusted proxies. The queue worker and scheduler have a health check (Redis reachable), so `up --wait` can wait for them.
- `infra/scripts/deploy.sh`: backup, pull, migrations as `tolbazar_owner`, start, health and smoke checks, automatic return to the previous tag, `--rollback`, deploy history.
- CI: `images` workflow builds and checks the five images, deploys them on a throwaway stack with `deploy.sh`, runs smoke checks and pushes them to GHCR on `main`.
- `GO_LIVE_CHECKLIST.md`; `NAMECHEAP_DEPLOYMENT.md` §9 (application deploys).
- Post-deploy smoke test `infra/tests/app-smoke.sh` (45 read-only checks through the edge); the `images` workflow runs it against a production-mode stack behind the edge, deployed with `deploy.sh prod` (backup included).
- Fixed: the edge sent `Permissions-Policy`, `Referrer-Policy` and `X-Content-Type-Options` a second time, with its own values, next to the websites' (it now adds them only when the app sent none, and is the only source of `X-Robots-Tag`); the API replaced the edge's request id instead of reusing it (nginx's 32-hex id is now accepted), so one id now links the edge and API logs.
- Fixed: the customer website logged an `ENOENT` error each time it regenerated a page, because it tried to write its cache into its read-only container. The three sites now keep that cache in memory (`isrFlushToDisk: false`), and the `images` workflow fails if a site logs a write error.
- Fixed: the edge asked for more open files than some hosts allow and logged an alert at start; `worker_rlimit_nofile` is now 16384 (enough for 4096 connections), and the `infra` workflow fails on nginx alerts.
- Monitoring: `infra/scripts/monitor.sh` and `tolbazar-monitor@.service/.timer` (every 5 min; disk, memory, containers, API health, failed jobs, outbox and queue backlog, backup age, TLS certificate; alerts through `MONITOR_URL`). `NAMECHEAP_DEPLOYMENT.md` §7 rewritten.
- Backups: `pg-backup.sh` also archives the app's `storage` volume (photos, verification documents; read-only tar, age-encrypted, file count and SHA-256 in the manifest); `restore-test.sh` checks the archive; the CI drill covers it.

### Fixed — Phase 15, bug hunt part 2 (TolBazar-driver delivery walk-through)
- Checkout: "Place order" is disabled, and the summary marked busy, while a new price loads after the customer changes an option; before, a tap in that moment placed the previous quote (previous delivery method and total). The checkout e2e test holds the quote request open to check it.
- CI failed from 1 January: the birth-year rule put this year into the exported OpenAPI spec. New rule `NotAfterThisYear` (code `MAX`); the spec no longer contains a year.
- Auctions: a bidder who had been outbid saw only the new price on the auction page, nothing saying they no longer lead. The API's `viewer` now has `has_bid`; the website and the app show "Outbid" (existing ps/fa/en text) above the bid field. The web client's strict schema and the recorded fixtures include the new field.
- Auctions: with a 0% commission rule, sellers were told "TolBazar commission: AFN 0 · Pay the commission at a TolBazar office". The line is now shown only when there is something to pay (website and app).
- Admin website: staff who opened a page their role cannot use (audit log, users, a user, orders, an order), from a bookmark or a shared link, got "Something went wrong". They now get "Your role cannot do this." in their language, as the queue pages already did. The menu already hid these pages.
- CI: some GitHub runners have their own proxy on 127.0.0.2:443, so the edge could not listen on port 443 of every address ("address already in use"). New edge setting `EDGE_BIND` (default every address, unchanged for servers); the `images` and `infra` workflows set it to 127.0.0.1.

### Fixed — Phase 15, bug hunt on the local test install
- Every Pashto and Dari page with a price answered with a server error: the API image had English locale data only, so formatting AFN in `ps_AF`/`fa_AF` failed. `backend/Dockerfile` installs `icu-data-full`; the `images` workflow checks Pashto and Dari money formatting in the image; `local-server-smoke.sh` opens a priced store page in ps and fa.
- In Chrome, Pashto dates, numbers and prices became English once the page was interactive (Chromium has no Pashto locale data), with a React hydration error. `@tolbazar/i18n` no longer asks `Intl` for Pashto: numbers use Dari's data (same digits), dates use Pashto month and weekday names in year-month-day order, as the Flutter apps do. New `formatPercent`, used by the vendor and admin sites.
- English dates with a time caused a hydration error: Node writes a narrow no-break space before "PM", browsers a plain space. `formatDate` now uses plain spaces.

### Added — Phase 15, vendor website part 3b
- PR #8 merged to `main` on 2026-12-31 (merge commit `eb09204`); its images are on GHCR.
- Added: the phone apps can use a staging or local trial server: they send the staging key when built with `--dart-define=STAGING_KEY=...`, debug builds trust a user-installed certificate authority, staging serves product photos without the website login, and `local-server.sh apps` prints the build commands.
- Added: `infra/tests/local-server-smoke.sh`, run by CI after a local-server install. Fixed in `local-server.sh`: git refused the checkout under `sudo`, and the proxy was not yet answering when `update`/`start` returned.
- Added: `infra/scripts/local-server.sh` and `LOCAL_SERVER.md`: a one-command trial install on a local Linux server (same containers and deploy script as the VPS; local HTTPS, demo data, sign-in codes from the log). `deploy.sh` can take a local database dump instead of the off-site backup (`LOCAL_BACKUP_DIR`, not for prod).
- Fixed: on the customer site, a refused order cancel lost its reason as soon as the page refreshed, and the thanks after a new rating disappeared with the rated item; both now stay.
- Fixed: on the customer Stars page, the "Your coupon is ready" message and coupon code disappeared as soon as the page refreshed to the new balance, whenever the customer could no longer afford the same reward.
- Translation review: `review.mjs export` / `import` (in `web/packages/i18n/scripts/`) put every Pashto and Dari text of the websites, apps and API in one spreadsheet for native speakers and apply their corrections safely; see `TRANSLATION_REVIEW.md`.
- Fixed: the vendor property form labelled sale / rent as just "For" (Pashto "د"); it now says "Sale or rent" in all three languages.
- Grocery and restaurant-food products can now be created and edited on the vendor site (ordinary products, no extra details).
- Vendor website: team (members and invitations; invite by mobile number, change role, remove or cancel; owners manage managers and staff, managers staff only), store staff (store manager / cashier / packer per store), money (available to pay out, owed by and to TolBazar, totals, settled sales, payouts; the owner asks for a payout with an `Idempotency-Key` derived from a per-page nonce and the request), ratings (1–5 feedback per store with topic scores, store filter, paging, one public reply; never Stars), and real-estate, vehicle and handicraft product details on create and edit. Team and money answer 404 to staff.
- API client: member, store staff, statement, payout and vendor rating contracts (`vendor-members`, `vendor-store-staff`, `vendor-statement`, `vendor-payouts`, `vendor-ratings`, `vendor-product-vehicle`), checked against responses recorded by `tests/Feature/Vendor/VendorTeamMoneyFixturesTest.php`.
- CI: the `zap` workflow also builds the vendor site and scans its sign-in page.
- Vendor browser tests: `team.spec.ts` (second demo owner and a freshly invited staff member); the password sign-in helper also waits out the test-only resend cooldown once.

### Added — Phase 15, vendor website part 3a
- Vendor website: orders (newest first, by status and store; details with items, totals, delivery address for own delivery, history; the order's allowed steps by role — accept, decline with a reason, prepare, ready, hand over a pickup order with the customer's code, cancel with a reason, accept or refuse a return); deliveries list; the business's own drivers (`vendor_drivers`: add, rename, vehicle, stop / start using) and giving a ready own-delivery order to one; asking TolBazar for a courier again after a failed delivery.
- API client: vendor order, delivery job and vendor driver contracts (`vendor-orders`, `vendor-order`, `vendor-order-delivery`, `vendor-delivery-jobs`, `vendor-drivers`), checked against responses recorded by `tests/Feature/Vendor/VendorOrderFixturesTest.php`. The vendor-side order type is `StoreOrder` (the customer's `VendorOrder` keeps its name).
- Vendor browser tests place real customer orders through the public API (fresh TEST DATA customer in the `*_e2e` database); the SMS sign-in helper waits out the test-only resend cooldown once.

### Added — Phase 15, vendor website part 2
- Vendor website: stores (create, details, open / pause / close; opening is refused with what is still missing), opening hours (Saturday first, Kabul time), own-delivery fees and range from `vendor_delivery_settings`; products (category with its attributes, ps / fa / en texts, photos, variants, send for review with what is still missing, archive, restore, delete); stock and prices per store (amounts typed in afghanis and sent as puls, stock in / out with a reason, counted totals sent with `expected_version` so a stale count is refused, history); discounts (whole business, a store or a product; percent or amount; Kabul-time window). New sections are shown only to roles that may use them.
- API client: vendor store, hours, delivery settings, category, product, offer, movement and discount contracts, checked against responses recorded by `tests/Feature/Vendor/VendorCatalogFixturesTest.php`.
- Vendor site CSP allows images from the media origin (`MEDIA_ORIGIN`, else the API's origin).
- Vendor e2e API (`e2e/backend.sh`): serves photos (`storage:link`), uses `127.0.0.1` for `APP_URL`, and shortens the SMS resend cooldown to 5 s for the test run only.

### Added — Phase 15, vendor website part 1
- Vendor website `web/apps/vendor` (`VENDOR_WEB.md`): sign-in by SMS code, or password + second factor for owners and managers (an owner on the SMS route is moved to the password step); 12-hour idle sign-out; business chooser and invitations; apply (password first), verification documents and submit; business details with legal fields locked under review; account (name, password, sign out everywhere). Pages under `/{locale}/b/{business}`; another business's pages answer 404.
- `vendor.*` messages in ps / fa / en (not in the mobile ARB files).
- API client: `createVendorApi` and vendor contracts (`src/vendor.ts`) checked against responses recorded from the backend tests (`vendor-me`, `two-factor-challenge`, `vendor-business(es)`, `vendor-documents`, `vendor-invitations`).
- `GET /me` returns `has_password` (whether a password is set; never the password or hash).
- `DemoVendorSeeder` (DEMO DATA, dev/test only, refuses production): two demo owners with a public password, a staff member and an invited manager, for the vendor browser tests (`web/apps/vendor/e2e/backend.sh`, port 8003). CI builds the vendor site and runs its browser tests.

### Added — Phase 14 (Testing & security)
- k6 load test (`loadtest/`): search with a product page, checkout (cart, quote, cash-on-delivery order with pickup) and bidding at rising fixed arrival rates against a throwaway API; `report.md` gives the highest passing rate per flow. `LoadTestSeeder` (LOAD TEST DATA, `*_e2e` / `*_load` databases only) makes the customers, tokens and stock. CI workflow `loadtest` puts the report in the job summary and the `loadtest-report` artifact; the numbers are for the CI runner, not the VPS.
- OWASP ZAP baseline (`security/zap/`, CI workflow `zap`): passive scan of the customer site and the admin sign-in against the demo-catalogue API; header, cookie and disclosure rules fail the job, the rest are listed in the summary and the `zap-report` artifact.
- Customer and admin websites send `Cross-Origin-Opener-Policy` and `Cross-Origin-Resource-Policy: same-origin` (ZAP warning 90004); new `security-headers` browser tests check the headers ZAP fails on. `SECURITY_POLICY.md` now says plainly that scripts still allow `'unsafe-inline'`.
- The public browse rate limit (product lists and pages, per client address) is now `tolbazar.search.browse_per_minute` (`BROWSE_RATE_LIMIT_PER_MINUTE`, default 120 as before). The ZAP job raises it: without the edge proxy all its page loads reach the API from one address, which turned product pages into 500s.
- Flutter integration tests (`mobile/apps/*/integration_test/`, `mobile/integration_test.sh`): the customer app searches, checks out with pickup and bids on a live auction; the driver app goes online, receives a real order, picks it up and delivers it with the customer's code. They run against a live API seeded by `MobileE2ESeeder` (TEST DATA, `*_e2e` only), headless and on an Android emulator in CI (`mobile` workflow, `integration` job).
- Each mandatory scenario test is tagged `scenario-N` (Pest group). `backend/scripts/scenarios.sh` runs the 22 groups and fails when one is empty, red or skipped; CI runs it, puts the table in the job summary and uploads it as the `scenario-report` artifact.

### Changed
- Phase 13 approved by the owner on 2026-12-10; Phase 14 (Testing & security) started.

### Added — Phase 13 (Admin dashboard & analytics)
- Admin API: `/admin/me`, `/admin/dashboard` (work queues registered by each module through `Shared\Admin\WorkQueues`; KPIs with `reports.view`), `/admin/reports/sales` (JSON or CSV) and `/admin/reports/finance`, `/admin/users` (search, suspend, reinstate, staff roles), `/admin/orders`, `/admin/audit-logs`. New permissions `dashboard.view`, `reports.view`, `users.manage`, `roles.manage`, `orders.view`, `audit.view`. New `Admin` module; sales figures through `Orders\Contracts\SalesAnalytics`, finance figures from the ledger through `Finance\Contracts\FinanceSummary`.
- Admin web app `web/apps/admin`: two-step staff sign-in (password, then TOTP), permission-based navigation, dashboard with a 14-day sales chart, reports with CSV download, users, orders, audit log, and review / approval screens for the moderation, finance and Stars areas built in earlier phases.
- `admin.*` messages in ps / fa / en (not included in the mobile ARB files).
- `DemoStaffSeeder` (DEMO DATA, dev/test only, refuses production): one staff account per admin role with a public password and TOTP secret, for the admin end-to-end tests.
- CI builds the admin app and runs its browser tests.
- Admin create forms from one typed field registry (money in afghanis → minor units, percent → basis points, Kabul-time dates, translatable ps / fa / en names, GeoJSON, attribute choices): commission rules, Stars rules / rewards / campaigns / adjustments, delivery fee rules and zones, categories and attributes, driver payouts, COD remittances and seller commission payments (with an `Idempotency-Key` made per attempt).
- Admin screens for business and driver documents (served through the admin app with `nosniff` and a locked-down CSP), the finance journal with reversal, flagged bids with seller suspend / reinstate, Stars wallets (freeze / unfreeze) and Stars reconciliation; zone activate / deactivate and fee rule deactivate.
- `GET /admin/auction-bids/flagged` returns `seller_profile` (uuid, name, status), the id `auction-sellers/{seller}/suspend` takes.
- `DemoStaffSeeder` adds a one-page DEMO licence to the pending demo business.

### Fixed
- Admin sign-in keeps the typed login after a wrong password (found by the browser tests).
- A form field named `area` (delivery zones) was shadowed by the hidden key that names the registry area; the server reads its own keys as `_area`, `_action`, `_id`, and a unit test refuses field names that clash (found by the browser tests).

### Added — Phase 12 (Ratings & verticals)
- Design `RATING_SYSTEM.md`: store and driver ratings from real completed orders, edit window, replies, reports, moderation, Bayesian aggregates; real estate, vehicles and handicrafts details.
- Ratings module (feedback; separate from Stars): rate a store after completion and the driver after delivery, separately; sub-scores per topic; edit window; phone numbers and links refused; held for moderation on signals (new account with a comment, velocity, praise from a linked account); reports; one store reply; moderation (publish, hide, restore, remove) with an append-only log and audit; average, count and Bayesian score on stores and drivers; `ratings:recompute` nightly.
- Contracts `Orders\RatableOrders`, `Delivery\DriverRatings`, `Vendor\StoreRatings`; vendor abilities `ratings.view`, `ratings.respond`; admin permission `ratings.moderate`.
- Dispatch orders drivers by the Bayesian rating score instead of the raw average.
- Tests: scenarios 18 and 19 (303 backend tests).
- Customer website: `/ratings` page (rate a store or courier with 1–5, topic scores and a comment; edit within the window; status of each rating and the store's reply), account link, store-page ratings section with summary, score distribution, topic averages, replies, report and paging; 2 browser tests.
- Customer app: ratings screen with a rating sheet (rate and edit), account entry, store-page ratings section with report; 5 widget tests.
- API client: typed ratings methods and zod contracts checked against responses recorded by the backend tests; ps/fa/en ratings text.
- Verticals module: real estate, vehicle and handicraft details on products and auctions (`property_details`, `vehicle_details`, `handicraft_details`, database guards), validated per category vertical; VIN only for the seller and moderators; contract `Verticals\VerticalDetails`.
- Enquiry-only real estate and vehicle products: `409 OFFER_ENQUIRY_ONLY` from the cart, unavailable in quotes, `GET /products/{uuid}/contact` returns the store phone after sign-in; auctions need details before submission (`AUCTION_DETAILS_REQUIRED`).
- Search filters `vertical`, `make`, `year_min`, `year_max`, `fuel`, `transmission`, `purpose`, `property_type`, `rooms_min`, `area_min` on products and auctions (database, Meilisearch and test engines).
- Website and app: details card on product and auction pages, contact button instead of Add to cart; website search shows vehicle and property filters. DEMO store "Kabul Motors" and handicraft details in the demo seeder. Tests: 5 backend, 3 browser, 4 widget.

### Added — Phase 11 (Stars & rewards)
- Stars module (loyalty points; separate from ratings): cached wallet, append-only ledger with lots consumed first-to-expire, lot consumptions, pending Stars, expiry, frozen wallets, nightly reconciliation (`stars:release-pending`, `stars:expire`, `stars:reconcile`).
- Earning only by admin-approved rules: purchase amount (on goods paid, after coupons, without delivery), first completed order, registration; caps per day / month / lifetime / once; campaigns with a multiplier or bonus and a Stars budget. Every earning has a unique key, so repeated events add nothing.
- Rewards that issue personal, single-use, platform-funded coupons (`TB-XXXX-XXXX`); idempotent redemption; stock; coupon expiry.
- Checkout: `coupon` on `POST /checkout/quote`, discount split across stores by goods share, coupon used inside the order transaction, returned when every store order is cancelled; quote `coupon` and per-store `stars_discount`.
- Finance: `stars_discount` journal entry (Dr `expense:promotions:stars` / Cr store payable) when the store order completes.
- Admin API with maker-checker for rules, campaigns, rewards and manual awards / deductions; wallet freeze; permission `stars.manage`; audit records.
- Contract `Stars\StarCoupons`; `orders.vendor_order_completed` carries `stars_discount` and `customer_completed_orders`.
- Tests: scenarios 14–17 and a two-process redemption race (294 backend tests).
- Customer website: `/stars` page (balance, pending and expiring Stars, rewards with Redeem, my coupons, history), account link, coupon choice and Stars discount at checkout, Stars discount on the order page; 2 browser tests.
- Customer app: Stars screen with idempotent Redeem, account entry, coupon choice and Stars discount at checkout and on orders; 6 widget tests.
- API client: typed Stars methods and zod contracts checked against responses recorded by the backend tests; ps/fa/en Stars text; DEMO Stars rules, rewards and customer in the demo seeder.

### Changed
- API client: the quote's `stars` placeholder is replaced by `coupon`; quote groups have `stars_discount`.

### Added — Phase 10 (C2C auctions, cash only)
- Auctions module: seller profiles, drafts with photos, submission and moderation (approve, reject, cancel), scheduled start, browse and search, watchlist, bid history with masked bidders.
- Bidding in one transaction with the auction row locked and the database clock: minimum and increment, self-bid refused (also by a trigger), typo ceiling, idempotent bids, anti-sniping extensions up to a limit, shill-bidding flags for moderators.
- Closure (`auctions:close-due`, every minute, `SKIP LOCKED`): won with a transaction, or unsold below the reserve or without bids; `auctions:start-due` and `auctions:complete-due`.
- Cash at handover: seller marks handed over, buyer confirms (or auto-completion after `auctions.auto_complete_days`), buyer no-show after the payment due date, one dispute per sale decided by a moderator.
- Auction commission: `commission_rules.stream = auction`, snapshot at closure, charged on completion to the seller's receivable; office payments (`/admin/finance/seller-commission-payments`); owed commission blocks new listings.
- Contracts `Identity\AccountSignals`, `UserDirectory::findByUuid`, `ProductCatalog::categorySummary`, `Finance\SellerBalances`, `CommissionRates::forAuction`; permission `auctions.moderate`.
- Tests: scenarios 10–13 including a two-process concurrent-bid test (280 backend tests).
- Customer website: auctions list, auction page with bidding, watch and bid history, seller page, My auctions with the after-sale steps, and the sell flow (seller profile, draft, photos, review); 3 browser tests.
- Customer app: auctions, auction screen with bidding (idempotent retries) and watch, seller page, My auctions with the after-sale steps; 12 widget tests. Listing from the app is not built yet.
- API client: typed auction methods and schemas checked against recorded API responses; ps/fa/en auction text; DEMO auctions in the demo seeder.

### Fixed
- Flutter app: "Try again" and pull-to-refresh failed in debug builds (`AsyncView` passed a Future-returning function to `setState`).
- Commission rules are matched against the database wall clock, so a rule approved moments earlier applies within the same request transaction (an intermittent failure in the scenario 20 test).

### Added — Phase 9 (Payments & finance, cash only)
- Finance module: double-entry ledger (balanced and append-only, enforced by the database), account balances, postings from `delivery.job_delivered`, `orders.vendor_order_completed`, `orders.refund_approved` and `orders.refund_paid`, reversal entries.
- Commission rules (business / category / global, priority, validity) with two-admin approval; per-item snapshot at order placement; commission charged at completion; commission gaps list.
- Refund approval with a second approver above `FINANCE_REFUND_SECOND_APPROVAL_OVER`, refund payment, rejection (`/admin/refunds`).
- Driver cash hand-ins, driver payouts, store payouts with commission netting; four-eyes rules in code and database constraints.
- `finance:reconcile` (nightly): ledger and driver-cash checks, open mismatches for staff to resolve.
- Store statement and payouts API; driver balance in `/driver/earnings`; admin finance API; permissions `finance.view`, `finance.operate`, `finance.rules`, `refunds.approve`.
- Contracts `Finance\CommissionRates`, `Finance\CourierBalances`, `Delivery\PlatformCouriers`, `ProductCatalog::categoriesOfProducts`, `VendorTenancy::businessIdByUuid`.
- Tests: scenarios 20 and 21, reconciliation, netting, gaps, rule resolution, tenancy (267 backend tests).

### Added — Phase 8 (Three-model delivery)
- Delivery module: drivers (apply, documents, review, suspend), store drivers, delivery zones (Geography), fee rules, delivery jobs with a fee/commission/earning snapshot, offer waves with first-accept-wins, escalation and admin assignment, courier steps, customer delivery code (hashed, 5 attempts), failed delivery, release, positions (partitioned history, 90 days), driver earnings (pending).
- TolBazar delivery at checkout (zone + fee rule), with reasons `ADDRESS_REQUIRED`, `OUT_OF_AREA`, `NOT_YET_AVAILABLE`.
- Schedules `delivery:dispatch` (10 s) and `delivery:prune-locations`; deploy step `delivery:ensure-partitions`.
- Driver app (`mobile/apps/driver`, Flutter): sign-in, online switch, offers, job screen with OpenStreetMap, delivery code, failure reasons, release, earnings; ps/fa/en; 15 widget tests; built in mobile CI.
- Customer tracking on the website and in the app: status, courier, last position time, delivery code.
- Tests: scenarios 6–9, accept race between two processes, tenancy (API and database), onboarding, rules (260 backend tests).

### Fixed — Phase 8
- The web checkout schema rejected the new `OUT_OF_AREA` reason; added to the schema, messages and app.
- The concurrency tests no longer depend on file order for their shared helper.

### Added — Phase 7 (Multi-vendor orders), backend
- Orders module: checkout quote (live prices, per-store fulfilment options and fees from `vendor_delivery_settings`, issues, 15-min quote), order placement in one transaction (parent order + one vendor order per store, snapshots, stock reservations, outbox events, cart cleanup), vendor order state machine, customer cancellation, vendor rejection/cancellation, accept timeout, pickup codes, returns with refund requests, completion after the return window.
- Customer `/orders` and vendor `/vendor/businesses/{b}/orders` APIs; abilities `orders.view`, `orders.fulfil`, `orders.cancel`.
- Shared `idempotent` middleware and `idempotency_keys` table (`idempotency:prune`); schedules `orders:expire-unaccepted`, `orders:complete-due`.
- Contracts `Identity\AddressBook`, `Cart\CartLines`, `Vendor\FulfillmentQuotes`, `StockLedger::restock`; order-snapshot fields on `OfferListing`.
- Database triggers: order sums, refund cap, frozen money columns, append-only items and history.
- Tests: checkout, lifecycle, scenario 5, two-process last-unit concurrency, problem-title catalogue (244 total).

### Added — Phase 7, customer screens
- Website: `/checkout` (address choice, new address with browser location, per-store way of receiving with fee/ETA, live re-quote, totals, cash on delivery, note), `/orders` and `/orders/{id}` (per-store status, pickup code, history, refunds, cancel and return); BFF routes for addresses, quote, orders, cancel and return; cart checkout button enabled.
- App: checkout, new-address screen (device location via `geolocator` 14.1.2; Android/iOS location permission), orders list and order screen with cancel and return; account → My orders; cart checkout enabled (sign-in first for guests).
- api-client: provinces, addresses, quote, place order (Idempotency-Key), orders, cancel, return, with contract fixtures recorded from the real API.
- ps / fa / en text for checkout, addresses, orders and the new error codes.
- Demo seeder: labelled demo delivery settings for two stores.
- Tests: web e2e checkout (2), app widget tests (9).

### Changed
- `cart.checkoutSoon` text removed (checkout exists now).
- ARB generator: only keys with two or more plural forms become an ICU plural (a lone `.other` key, such as `orders.reason.other`, stays a plain string).

### Fixed
- The architecture (module-boundary) tests and the new Concurrency suite are now part of `php artisan test` and CI.
- CI backend job installs `pcntl` and `posix`.
- Web visual baselines are rendered on GitHub's runners (manual `snapshots` job); machine-specific text anti-aliasing made locally generated baselines fail in CI. Failed visual tests explain themselves in the job log.


### Added — Phase 6 (Customer web & mobile), in progress
- Cart module: guest carts (hashed `X-Cart-Token`) and account carts, multi-vendor grouping with live prices, per-line stock/limit/availability issues, per-store minimum order, merge on sign-in, daily guest-cart pruning; wishlist (`/me/wishlist`).
- `Search\Contracts\OfferListings`; `VendorTenancy::storesByIds` and `TenantStore::$minOrderAmount`.
- `web/` pnpm + Turborepo workspace: `@tolbazar/tokens` (generated Tailwind theme, TS and Dart tokens from `design/tokens.json`, drift and WCAG contrast tests), `@tolbazar/i18n` (ps/fa/en catalogues, Kabul time / Solar Hijri, AFN formatting), `@tolbazar/api-client` (OpenAPI types, zod contract tests on recorded API responses), `@tolbazar/ui` (RTL-safe components, logical-properties lint, Afghani-sign font subset).
- Customer website `web/apps/customer` (Next.js 16): home, categories, search, product, storefront, cart, wishlist, account, SMS sign-in in ps/fa/en; BFF with HttpOnly `__Host-` session/cart cookies and Origin checks; Playwright RTL/visual/shopping tests; Lighthouse 3G check (`pnpm lighthouse`).
- `DemoCatalogSeeder` (DEMO DATA, refuses production) for local development and end-to-end tests.
- Flutter `mobile/packages/ui` (`tolbazar_ui`): generated tokens, theme, Kabul Solar Hijri dates and AFN formatting matching the website, shared widgets, RTL/colour convention test; Vazirmatn and Afghani-sign fonts.
- Flutter customer app `mobile/apps/customer`: home, search, product, storefront, cart, wishlist, SMS sign-in, language switch in ps/fa/en; ARB files generated from the web catalogues (`build-arb.mjs`); 48 Flutter tests; `mobile` CI workflow (analyze, tests, debug APK).
- `TRUSTED_PROXIES` setting for the API; edge route for product photos on the site's own origin (`/storage/media/`).
- 10 new backend tests (218 total).

### Changed
- Design token `danger` #D64545 → #D03F3F (WCAG AA with white text); `family-latin` now lists Inter first.

### Fixed
- Web e2e: the visual snapshots mask product photos (their boxes still count). CI's PHP stores AVIF renditions, which decode slightly differently from the WebP used where AVIF is unavailable, and `home-en` drifted past the 1% limit.
- Backend tests that passed locally but failed in CI: `TrustedProxyTest` now overrides `TRUSTED_PROXIES` even when `.env` defines it (Laravel reads `$_SERVER` first and caches what it loaded from `.env`); the product-image test expects AVIF renditions next to WebP when the PHP build supports AVIF.
- CI: the gitleaks job fetches full history so it can scan the pull request's commit range.
- CI: every workflow failed at checkout because `actions/checkout` creates a SHA-1 repository and cannot fetch this SHA-256 repository's commits. Workflows now check out with an explicit `git init --object-format=sha256` + shallow fetch of `github.ref`.
- OpenAPI export warning on `PUT /me/password` (null-safe rule evaluation).
- Rate limits: unnamed `throttle` middleware shared one counter per client across all routes; each limiter now has its own key.
- `search:reindex` failed when run a second time (asynchronous Meilisearch index create/delete).
- Website: Pashto dates no longer show ICU's Latin era marker ("AP").

### Added — Phase 5 (Catalog & inventory), 2026-12-03
- Catalog module: 13 seeded categories (admin-configurable tree, max depth 3, inherited typed attributes), products with variants, review workflow (submit / approve / reject, re-review on content change, append-only history), product photos re-encoded to WebP renditions with metadata stripped (AVIF when the PHP build supports it) on a configurable `media` disk.
- Inventory module: offers (variant × store) with integer minor-unit prices and DB-enforced same-business composite FKs; stock with DB-enforced invariants (on_hand only via append-only movements); reservations (`StockLedger` contract: reserve / commit / release / expire); vendor-funded discounts (best single discount, brick/money rounding).
- Search module: `search_offers` visibility view, Meilisearch / PostgreSQL / test-only drivers, outbox-driven indexing, zero-downtime `search:reindex`, `search:refresh-discounts`; public `GET /products`, `/products/{uuid}`, `/stores/{slug}/products`.
- `Vendor\Contracts\VendorTenancy`; store and business status changes publish outbox events.
- 58 new tests (208 total): scenario 4, stock invariants incl. a randomized sequence, cross-tenant 404s on all 26 new vendor routes, real-Meilisearch integration (Meilisearch service added to CI).

### Added — Phase 4 (Vendor & store management), 2026-12-03
- Vendor module: businesses with a reviewed status workflow (draft → pending review → approved / rejected; suspend / reinstate), private verification documents (content-detected type, SHA-256), team members with owner/manager/staff roles and SMS invitations that require consent.
- Stores (branches): translatable names, map pin, slug, pickup / platform-delivery flags, minimum order, prep time; activation rules; weekly hours (Afghan week, past-midnight); vendor-run delivery settings (flat or by-distance fees, free-over threshold); store staff with DB-enforced same-business composite FKs; public storefront `GET /stores/{slug}`.
- Admin vendor review endpoints with the `businesses.review` permission; outbox events `vendor.business_*`.
- Vendor apps in Identity: owners/managers must sign in with password + second factor (SMS code or TOTP); `PUT /me/password`; `AppLoginGuard` and `UserDirectory` contracts.
- Shared: money presenter (brick/money, localized AFN), translatable fields helper and validation rule; phone helpers moved to the kernel.
- 40 new tests (150 total), incl. scenarios 2 and 3 and cross-tenant 404s on every vendor route.


### Added — Phase 3 (Backend & Authentication), 2026-12-03
- Laravel 13 API in `backend/`: modular monolith (`Shared`, `Geography`, `Identity`) with architecture tests enforcing module boundaries.
- Shared kernel: RFC 9457 problem responses with stable codes and ps/fa/en titles, request ids, locale negotiation, UUIDv7 public ids, append-only partitioned audit log, transactional outbox with idempotent consumers, SMS abstraction (dev/test drivers refused in production).
- Identity: phone + SMS-code registration/login, per-app Sanctum tokens and device sessions, logout / logout-all, profile and language, verified phone change, push tokens, delivery addresses (pin + landmark + province), global roles, admin password + TOTP login, `identity:create-admin` command.
- 34 Afghan provinces as reference data; `GET /geo/provinces` with ETag.
- OpenAPI 3.1 spec generated to `backend/openapi/openapi.json`; backend CI workflow (Pint, Pest on PostGIS + Redis, spec drift check).
- 110 automated tests (scenarios 1 and 22 for identity), `TESTING_STRATEGY.md`.


### Added — Phase 2 (Infrastructure, server-independent part), 2026-12-01
- Read-only VPS inspection script and dry-run-by-default Ubuntu hardening script (UFW, SSH, fail2ban, unattended upgrades, swap, Docker).
- Docker Compose data stack (PostgreSQL 16 + PostGIS, Redis 7.2, Meilisearch) on internal networks with least-privilege DB roles.
- Edge Nginx for production and staging hosts: TLS, security headers, rate limits, honest 503 pages, staging protection.
- Let's Encrypt issuance/renewal scripts and systemd timers.
- Encrypted (age) off-site (rclone) PostgreSQL backups with automated restore drill.
- Edge smoke tests (30 checks) and GitHub Actions infra CI.
- `NAMECHEAP_DEPLOYMENT.md`, `BACKUP_RECOVERY.md`, `.gitignore`.

### Added — Phase 1 (Architecture & Planning), 2026-12-01
- System architecture, ADRs, and domain designs (multi-vendor orders, three-model delivery, auction lifecycle, Stars lifecycle, double-entry finance).
- Database ERD, data dictionary (with proposed table consolidations), retention and index policy.
- Reference PostgreSQL DDL for integrity-critical tables (`docs/schema/reference_core.sql`) and a 54-check validation harness (`docs/schema/validate_core.sh`).
- API v1 contract, authentication and authorization architecture.
- Module dependency map and build order.
- Security policy and threat model.
- Design system and tokens sampled from owner-supplied brand references (`docs/brand/references/`).
- 16-phase roadmap with acceptance-scenario mapping; development status report.
