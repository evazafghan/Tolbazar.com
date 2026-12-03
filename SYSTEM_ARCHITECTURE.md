# TolBazar — System Architecture

> Status: **Phase 1 design — not yet implemented.** Nothing described here exists as running code yet. See `DEVELOPMENT_STATUS.md`.
> Brand: **TOLBAZAR | ټول بازار** · Domain: `tolbazar.com` · Market: Afghanistan · Currency: AFN

---

## 1. Scope

TolBazar is a **B2C + C2C** marketplace. It is **not** a B2B/wholesale platform. Wholesale accounts, supplier portals and quotations are out of scope by design.

| Commercial model | Who sells | Who buys | Transaction record |
|---|---|---|---|
| B2C catalog | Verified business (vendor) store | Customer | `orders` → `vendor_orders` |
| C2C auction | Any eligible customer | Any other customer | `auctions` → `auction_transactions` |
| C2C classifieds (real estate, vehicles, handicrafts) | Customer or vendor | Customer | Listing + lead/offer, optional auction |

One `users` row can be a buyer and a C2C seller at the same time. Becoming a commercial vendor is a separate, verified step (`businesses`).

---

## 2. System Context

```mermaid
flowchart LR
  subgraph Clients
    CW[Customer Web<br/>tolbazar.com<br/>Next.js]
    VW[Vendor Dashboard<br/>vendor.tolbazar.com<br/>Next.js]
    AW[Admin Dashboard<br/>admin.tolbazar.com<br/>Next.js]
    CA[Customer App<br/>Flutter]
    VA[Vendor App<br/>Flutter]
    DA[Driver App<br/>Flutter]
  end

  subgraph VPS["Namecheap VPS (Docker Compose)"]
    NG[Nginx<br/>TLS, rate limits, static cache]
    API[Laravel API<br/>api.tolbazar.com /api/v1]
    RV[Laravel Reverb<br/>WebSockets]
    QW[Queue workers<br/>Horizon]
    SC[Scheduler]
    PG[(PostgreSQL 16)]
    RD[(Redis 7)]
    MS[(Meilisearch)]
  end

  OS[(S3-compatible<br/>object storage + CDN)]
  EXT[FCM · SMS gateway · Email · WhatsApp*<br/>Payment providers* · Maps tiles]

  CW & VW & AW -->|BFF: server-side calls| NG
  CA & VA & DA -->|HTTPS + Bearer token| NG
  NG --> API & RV
  API --> PG & RD & MS & OS
  QW --> PG & RD & MS & EXT
  SC --> RD
  API --> RD
```

`*` = integration only after commercial and technical verification (see §13).

---

## 3. Repository Layout (monorepo)

One Git repository, three toolchains, clearly separated:

```
/
├── backend/                 Laravel 11+ modular monolith (PHP 8.3)
│   ├── app/Modules/<Module>/   one folder per bounded module (see §4)
│   ├── app/Shared/             money, ids, idempotency, audit, localization kernel
│   ├── database/               core migrations; module migrations live in modules
│   ├── tests/                  Pest: Unit / Feature / Architecture / Concurrency
│   └── openapi/                generated OpenAPI 3.1 spec
├── web/                     pnpm workspace (Turborepo)
│   ├── apps/customer        tolbazar.com
│   ├── apps/vendor          vendor.tolbazar.com
│   ├── apps/admin           admin.tolbazar.com
│   ├── packages/tokens      design tokens (generated from /design/tokens.json)
│   ├── packages/ui          shared React components (RTL-first, Tailwind)
│   ├── packages/i18n        ps-AF / fa-AF / en message catalogs
│   └── packages/api-client  typed client generated from OpenAPI
├── mobile/                  Flutter workspace (melos)
│   ├── apps/customer
│   ├── apps/vendor
│   ├── apps/driver
│   └── packages/{core,ui,api,l10n,offline}
├── design/tokens.json       single source of truth for colors/type/spacing
├── infra/                   docker-compose, nginx, backup scripts, CI
└── docs/                    brand references, schema reference DDL, ADRs
```

**Why a monorepo:** one source of truth for the OpenAPI contract and design tokens. Generated clients for web and mobile can't drift from the API without CI failing.

---

## 4. Backend: Laravel Modular Monolith

### 4.1 Module list

| Module | Responsibility |
|---|---|
| `Identity` | users, OTP, sessions/tokens, roles & permissions, profiles, addresses, verification |
| `Geography` | provinces, districts, neighborhoods, delivery zones |
| `Vendor` | businesses, members, documents, stores (branches), staff, hours, vendor delivery settings |
| `Catalog` | categories, products, variants, images, attributes, approvals |
| `Inventory` | store stock, reservations, movements |
| `Search` | Meilisearch indexing projections (read-only consumer of Catalog/Auctions) |
| `Cart` | carts, cart items, checkout sessions |
| `Orders` | parent orders, vendor sub-orders, items, status history, cancellations, refunds |
| `Delivery` | platform drivers, vendor drivers, jobs, offers, assignments, tracking, proofs |
| `Payments` | payment intents, provider adapters, webhooks, COD collection |
| `Finance` | double-entry ledger, commissions, payouts, reconciliation |
| `Auctions` | C2C listings, bids, closure, winners, auction transactions, disputes |
| `Stars` | loyalty wallet, rules, campaigns, lots, redemptions (**loyalty points**) |
| `Ratings` | 1–5 ratings of vendors and drivers (**feedback**, never mixed with Stars) |
| `Listings` | specialized verticals: real estate, vehicles, handicrafts |
| `Notifications` | push/SMS/email/WhatsApp fan-out, preferences, logs |
| `Support` | tickets, messages, disputes intake |
| `Admin` | back-office endpoints, reports, system settings, feature flags |
| `Audit` | append-only audit log |

### 4.2 Internal module structure

```
app/Modules/Orders/
├── Models/              Eloquent models (module-private unless exported)
├── Actions/             single-purpose use cases (PlaceOrder, CancelVendorOrder…)
├── Http/Controllers/    thin; validate → authorize → call Action → Resource
├── Http/Requests/       FormRequest validation
├── Http/Resources/      API output shapes
├── Policies/            authorization
├── Events/              domain events (VendorOrderDelivered…)
├── Listeners/
├── Contracts/           the ONLY classes other modules may depend on
├── Database/Migrations/
└── routes.php
```

### 4.3 Module boundary rules (enforced by tests)

1. A module may call another module only through its `Contracts/` interfaces or domain events.
2. A module never writes to another module's tables. Reads across modules go through contracts or read-models.
3. Cross-module side effects run through **events**, for example `VendorOrderCompleted` → Stars earns, Finance settles and Ratings opens an eligibility window.
4. Boundaries are enforced with Pest architecture tests (`arch()->expect('App\Modules\Orders')->not->toUse('App\Modules\Finance\Models')`) and run in CI.

### 4.4 Reliable events (transactional outbox)

Money, stock and Stars side effects must not be lost if a queue push fails after commit.

- Domain events that cross module boundaries are written to an `outbox_events` table **in the same DB transaction** as the state change.
- A dispatcher job relays outbox rows to Redis queues and marks them dispatched.
- Every consumer is **idempotent**, keyed on `event_id`. This is the basis of the "duplicate events do not create duplicate stars" guarantee.

### 4.5 Cross-cutting kernel (`app/Shared`)

- `Money` value object: integer minor units plus currency (see §8). Arithmetic uses `brick/money`; floats are never used.
- `PublicId`: UUIDv7 generation and route binding.
- `Idempotency` middleware: `Idempotency-Key` header, stored in Redis for 24h, with a DB fallback for money endpoints.
- `Localization`: `Accept-Language` resolution (`ps-AF`, `fa-AF`, `en`), translatable JSONB columns, Solar Hijri date formatting.
- `Audit`: trait plus observer that writes `audit_logs` for privileged actions.

---

## 5. Web Frontends (Next.js)

| App | Rendering | Notes |
|---|---|---|
| Customer `tolbazar.com` | SSG/ISR for home, categories, product and store pages; SSR for search; CSR for cart/account | SEO critical; `hreflang` for ps/fa/en; locale prefix `/ps`, `/fa`, `/en` |
| Vendor `vendor.tolbazar.com` | CSR behind auth with SSR shell | Data-dense tables, offline-tolerant forms |
| Admin `admin.tolbazar.com` | CSR behind auth, IP allow-list optional | Mandatory 2FA |

**Auth pattern: Backend-for-Frontend (BFF).**
- The browser never holds an API token. Next.js route handlers perform login and keep the Sanctum token in an `HttpOnly; Secure; SameSite=Lax` cookie scoped to that app's own subdomain.
- Server components and route handlers call `api.tolbazar.com` server-to-server.
- This keeps tokens out of XSS reach and works with SSR. CSRF is mitigated by SameSite plus an origin check on mutating BFF routes.

**RTL:** `<html dir>` is set from the locale. Tailwind uses logical properties (`ms-`, `me-`, `ps-`, `pe-`) only, and a lint rule bans `ml-`/`mr-`/`left-`/`right-` in shared UI.

---

## 6. Mobile (Flutter)

Three apps share packages:

| Package | Contents |
|---|---|
| `core` | env config, auth/session storage (secure storage), error model, connectivity |
| `api` | Dio client generated from OpenAPI, retry with backoff, gzip, ETag/If-None-Match |
| `offline` | local persistence (Drift/SQLite), outbound request queue for unstable networks, background image upload with resume |
| `ui` | design tokens, components (cards, status badges, bottom nav), RTL support |
| `l10n` | ARB files for ps/fa/en, Solar Hijri formatting |

**Driver app** location reporting:
- Adaptive interval: about 10 s while on an active job, 60 s while online and idle, none while offline.
- Positions are batched in the local queue and uploaded when connectivity returns. The server keeps only the latest point live; history is retained for the job.
- Battery and data budget are first-class constraints.

**Vendor drivers** sign in to the **same Driver app**, but with a `vendor_driver` identity. The app shows only that vendor's assignments. Platform-driver features (job marketplace, platform payouts) are hidden and also refused server-side (see `DELIVERY_ENGINE` design in §9.2).

---

## 7. Data Layer

- **PostgreSQL 16** is the system of record. Extensions: `pgcrypto`, `citext`, `btree_gist`, and `postgis` (delivery zones, nearby search).
- **Redis 7:** cache, queues (Horizon), rate-limit counters, OTP attempt counters, live driver positions (`GEOADD`), and auction hot state for read fan-out. Redis is **never** the source of truth for money, stock, bids or Stars.
- **Meilisearch:** product, store and auction search with Pashto/Dari tokenization. It is fed by queued projections and can be rebuilt from PostgreSQL at any time.
- **Object storage (S3-compatible):**
  - Public bucket (product images, served through CDN, resized to WebP/AVIF variants).
  - **Private** bucket (identity documents, business licences, delivery proofs), accessed only through short-lived signed URLs after a policy check.

Detailed tables: `DATABASE_ERD.md`, `DATABASE_SCHEMA.md`, reference DDL in `docs/schema/`.

---

## 8. Key Technical Decisions (ADR summary)

| # | Decision | Rationale |
|---|---|---|
| ADR-01 | **Modular monolith** in Laravel, not microservices | Team size and single-VPS start; modules can be extracted later along the boundaries above |
| ADR-02 | **Internal `BIGINT` PKs + public `uuid` (UUIDv7)** | Fast joins and small indexes; non-enumerable public IDs; v7 is time-ordered so indexes stay healthy |
| ADR-03 | **Money = `BIGINT` minor units (puls, 1 AFN = 100) + `currency CHAR(3)`** | Exact, fast, no float or rounding bugs. PHP has no native decimal, so integers plus `brick/money` are the safest option |
| ADR-04 | **Double-entry ledger** with DB-enforced balance and immutability | Required by spec §12. Corrections are reversal entries only |
| ADR-05 | **Transactional outbox** for cross-module events | No lost or duplicated side effects (Stars, settlements) |
| ADR-06 | **Fulfillment chosen per vendor sub-order** | Mixed fulfillment in one checkout (spec §6) |
| ADR-07 | **Separate `drivers` and `vendor_drivers` tables** | Spec rule 9. The DB composite FK makes cross-vendor assignment impossible |
| ADR-08 | **Pessimistic row lock (`SELECT … FOR UPDATE`) on the auction row for bids** | Simple, correct serialization; auction bid rates are far below row-lock limits |
| ADR-09 | **Stars = append-only ledger + lots for expiry** | Immutable history, FIFO expiry, idempotent earning |
| ADR-10 | **Ratings are a separate module and table from Stars** | Spec rule 8 |
| ADR-11 | **BFF auth for Next.js; Bearer tokens for Flutter** | Tokens never exposed to browser JS |
| ADR-12 | **OpenStreetMap-first** (tiles + Nominatim/Photon self-host later), Google optional | Google Maps coverage and billing in Afghanistan are uncertain; addresses are landmark-based (see §10) |
| ADR-13 | **PostGIS** for zones and proximity | Polygon zones and `ST_DWithin` driver matching with an index |
| ADR-14 | **Translatable fields as JSONB** `{"ps":"…","fa":"…","en":"…"}` | Three fixed locales; avoids translation-table joins on every read |

---

## 9. Domain Architectures

### 9.1 Multi-vendor order model

```mermaid
flowchart TD
  CS[checkout_session] -->|place order, 1 DB tx| O[orders<br/>parent, customer-facing]
  O --> VO1[vendor_order A<br/>fulfillment = platform_delivery]
  O --> VO2[vendor_order B<br/>fulfillment = vendor_delivery]
  O --> VO3[vendor_order C<br/>fulfillment = pickup]
  VO1 --> DJ1[delivery_job → platform driver]
  VO2 --> DJ2[delivery_job → vendor driver]
  VO3 --> PU[pickup code + ready notification]
  VO1 & VO2 & VO3 --> ST[settlement per vendor<br/>journal entries]
```

**Place order** runs as one database transaction:
1. Re-price every cart line from current `store_products` and write **price snapshots** onto `order_items`.
2. Lock the inventory rows (`FOR UPDATE`, ordered by id to avoid deadlocks) and verify available ≥ qty. Create `stock_reservations` with a TTL (configurable, default 15 min for online payment; for COD, until the vendor accepts or the order times out).
3. Compute delivery fees per vendor order, using the vendor's or platform's fee rules (never hardcoded).
4. Compute discounts and Stars redemption and allocate them proportionally to vendor orders.
5. Snapshot the commission rule onto the vendor order. Commission is computed at completion from the snapshot, so later rule changes don't rewrite history.
6. Insert the parent order, vendor orders, items and addresses, plus outbox events.

**Vendor order state machine:**

```
pending_payment → placed → accepted → preparing → ready ─┬→ out_for_delivery → delivered → completed
                    │          │                         └→ ready_for_pickup → picked_up  → completed
                    └→ rejected / cancelled (by customer, vendor, admin, timeout) → [refund flow]
delivered/picked_up → return_requested → returned → refunded (partial or full)
```

- The parent order status is **derived** from its children: all completed → completed; any active → in_progress; all cancelled → cancelled; mixed → partially_completed.
- Stock is deducted (reservation → movement) on **accepted**. Reservations are released on reject, cancel or expiry.

### 9.2 Three-model delivery engine

| | Platform delivery | Vendor delivery | Customer pickup |
|---|---|---|---|
| Courier | `drivers` (independent, platform-verified) | `vendor_drivers` (belong to one business) | none |
| Dispatch | automatic offer to nearest eligible drivers in zone; manual admin reassign | vendor staff assigns manually (auto later) | none |
| Fee rules | platform `delivery_fee_rules` | vendor `vendor_delivery_settings` + zones | none |
| Who sees the order | offered driver sees **only** pickup area + drop-off district until accept; full address after accept | only drivers of that business | vendor + customer |
| Proof | pickup scan + customer OTP + optional photo | customer OTP | pickup code shown by customer |
| Earnings | `driver_earnings` minus platform delivery commission → `driver_payouts` | vendor-internal earnings report; platform does **not** pay vendor drivers | none |

**Platform dispatch algorithm (v1):**
1. When a vendor order reaches `ready` (or `accepted` + estimated prep time), create a `delivery_job` in the pickup zone.
2. Find candidates:
   - Online, approved drivers.
   - Within *R* km (Redis GEO, then confirmed with PostGIS).
   - Vehicle type fits the package size.
   - Not at max concurrent jobs.
   - Sorted by distance, then rating, then idle time.
3. Send a `delivery_offer` to the top *N* in waves (configurable, e.g. 3 drivers, 30 s TTL). The first accept wins via a conditional update: `UPDATE delivery_jobs SET status='assigned' … WHERE id=? AND status='offering'`.
4. If nobody accepts, widen the radius. After *k* waves, escalate to the admin dispatch queue.
5. Every state change appends a `delivery_tracking_events` row and broadcasts on the private Reverb channel `vendor-order.{uuid}`.

**Multi-vendor batching:**
- A platform driver may carry several jobs (from different vendors) up to a configured cap.
- v1 does not do route optimization; it only checks pickup proximity.

### 9.3 C2C auction lifecycle

```mermaid
stateDiagram-v2
  [*] --> draft
  draft --> pending_review: seller submits
  pending_review --> scheduled: approved (start_at in future)
  pending_review --> rejected
  scheduled --> live: start_at reached (scheduler)
  live --> live: valid bid (anti-snipe may extend ends_at)
  live --> closing: ends_at reached
  closing --> won: highest bid ≥ reserve
  closing --> unsold: no bids / reserve not met
  live --> cancelled: admin/seller (only if no bids)
  won --> awaiting_payment
  awaiting_payment --> awaiting_fulfillment: paid / COD agreed
  awaiting_payment --> payment_failed: deadline missed → second-chance offer (optional)
  awaiting_fulfillment --> completed: delivered / picked up + confirmed
  awaiting_fulfillment --> disputed
  disputed --> completed
  disputed --> refunded
```

**Bid placement**, one transaction:
1. Run `SELECT * FROM auctions WHERE id=? FOR UPDATE`.
2. Assert all of the following:
   - `status='live'` and `now() < ends_at`.
   - `bidder_id ≠ seller_id` (self-bidding is also blocked at DB level via trigger).
   - The bidder is verified and not suspended.
   - `amount ≥ max(starting_price, current_price + min_increment)`.
   - `Idempotency-Key` is unused (unique `(bidder_id, idempotency_key)`).
3. Insert into `auction_bids`, update `auctions.current_price`, `current_winner_bid_id` and `bid_count`.
4. **Anti-sniping:** if `ends_at - now() < snipe_window`, set `ends_at = ends_at + extension` (capped by `max_extensions`).
5. Commit, then publish an outbox event for the outbid notification and the realtime broadcast.

**Closure:**
- The scheduler runs every minute: `SELECT … WHERE status='live' AND ends_at <= now() FOR UPDATE SKIP LOCKED`.
- The transition is idempotent, guarded by the status check.
- The closure time comes from the database clock, never from the client.
- Bids are immutable: no update or delete grants for the app role, enforced with a trigger.

The auction transaction is modelled **separately** from vendor orders (`auction_transactions`). It reuses the Payments, Delivery (platform delivery or pickup; seller-arranged where permitted) and Finance modules through contracts.

### 9.4 Stars (loyalty) engine lifecycle

```
business event (outbox) ──► rule evaluation ──► star_transaction(type=earn, status=pending, idempotency_key=rule:event)
                                                   │ after return window (configurable, e.g. 7 days post-completion)
                                                   ▼
                                             status=available  + star_lot(remaining, expires_at)
redeem ──► consume lots FIFO by expires_at ──► star_transaction(type=redeem, -n) + star_redemption (coupon issued)
nightly ──► expire lots past expires_at ──► star_transaction(type=expire, -remaining)
refund ──► star_transaction(type=refund_reversal) for stars earned on refunded amount
admin ──► star_adjustment (maker) ─approve (checker)─► star_transaction(type=admin_award|admin_deduction)
```

- `customer_star_wallets` holds **cached** balances. These are updated only inside the same transaction as a `star_transactions` insert, and a nightly job reconciles wallet = Σ ledger.
- `UNIQUE(idempotency_key)` on `star_transactions` guarantees that a duplicate event cannot double-award.
- Fraud controls:
  - Per-rule caps (per user per day or month).
  - Velocity checks.
  - Same-device/same-phone referral detection.
  - Wallet freeze flag.
  - Earning only from **completed and non-refunded** orders.

### 9.5 Financial architecture (double entry)

All money movement is a balanced **journal entry**. The main ledger accounts are:

| Account | Type | Owner |
|---|---|---|
| `platform:cash_on_hand` / `platform:bank:<id>` | asset | platform |
| `platform:payment_provider:<code>` (clearing) | asset | platform |
| `driver:<id>:cod_held` (cash a platform driver collected and must remit) | asset (receivable) | platform |
| `vendor:<id>:payable` (what platform owes vendor) | liability | vendor |
| `vendor:<id>:receivable` (commission owed by a vendor that collected COD itself) | asset | platform |
| `driver:<id>:payable` (earnings owed to platform driver) | liability | driver |
| `customer:<id>:credit` (refund store-credit) | liability | customer |
| `revenue:commission:<stream>` (product, delivery, auction, real_estate, vehicle, handicraft) | revenue | platform |
| `revenue:delivery_fees` | revenue | platform |
| `expense:promotions:stars` / `expense:promotions:coupons` | expense | platform |

**Example: COD order, platform delivery.** Item total 1,000 AFN, delivery fee 100 AFN, 10% commission and 20% delivery commission. When the driver delivers and collects 1,100 AFN:

```
Dr driver:D:cod_held                 1,100
   Cr vendor:V:payable                    900
   Cr revenue:commission:product          100
   Cr driver:D:payable                     80
   Cr revenue:commission:delivery          20
```

When the driver remits the cash: `Dr platform:cash 1,100 / Cr driver:D:cod_held 1,100`.

When the vendor is paid out: `Dr vendor:V:payable / Cr platform:bank`.

**Example: vendor-delivery COD**, where the vendor's own driver collects the cash. The platform never touches the cash, so the vendor owes the commission:

`Dr vendor:V:receivable 100 / Cr revenue:commission:product 100`.

This is netted against future payouts or invoiced.

**DB enforcement** (validated in `docs/schema/`):
- A deferred constraint trigger enforces Σ debit = Σ credit per entry at commit.
- Triggers block `UPDATE` and `DELETE` on posted entries and lines.
- A `CHECK` constraint makes each line exactly one of debit or credit, and positive.

### 9.6 Ratings

- One rating per `(rater, subject_type, ratable transaction)`, enforced by a unique constraint.
- Eligibility:
  - Vendor ratings require a `vendor_order` in `completed`.
  - Driver ratings require a `delivery_assignment` that is delivered and in which the rater is the order's customer.
- The rating window and edit window are configurable.
- Sub-scores (`rating_categories`) are stored per rating, with separate category sets for vendor and for driver.
- Aggregates (`avg`, `count`, Bayesian-smoothed score) are materialized on `stores` / `drivers` / `vendor_drivers` by a queued job. Vendors and drivers have **no write path** to ratings, only `rating_responses` (vendor reply) and `rating_reports`.

---

## 10. Afghanistan-specific Design Considerations

| Topic | Design response |
|---|---|
| **Addresses** | Most locations have no formal street address. Addresses are **pin + province/district/neighborhood + landmark text + phone**. The driver calls the customer; the phone number is masked through the app where possible |
| **Calendar** | Store UTC; display **Solar Hijri (هجری شمسی)** for ps/fa by default, with Gregorian optional. Friday is the weekend; the week starts Saturday |
| **Numerals** | Optional Eastern Arabic-Indic digits (۰۱۲۳) per locale; input accepts both |
| **Phone numbers** | Normalize to E.164 `+937XXXXXXXX`. Validate Afghan mobile prefixes from a configurable list, not hardcoded |
| **Payments** | COD-first. Mobile-money and bank integrations are adapters added only after verification (§13). International card processors are generally unavailable |
| **Connectivity** | Gzip/Brotli, small JSON, image variants, offline queue in apps, idempotent retries everywhere |
| **Devices** | Flutter minimum Android 7 (API 24) target to be confirmed; low-memory image decoding; no heavy animations |
| **Women's commerce / privacy** | Profile photos optional; driver sees only the minimum necessary customer data; phone masking |

---

## 11. Scalability Path

| Stage | Users (active) | Topology |
|---|---|---|
| Pilot | ≤ 10k | Single VPS, all services in Docker Compose |
| Growth | 10k–100k | Split DB onto its own VPS/managed PG; add read replica; CDN for all media; Meilisearch on own node |
| Scale | 100k–1M | Multiple stateless API nodes behind a load balancer; Redis separate (or cluster); PG primary + replicas + PgBouncer; partition `driver_locations`, `delivery_tracking_events`, `audit_logs`, `notification_logs` by month; Reverb scaled horizontally via Redis |

A single VPS will **not** serve 1M active users. The code stays stateless (no local file storage, no in-process state) so it can move to larger infrastructure without rewrites. Capacity is **measured** with k6 load tests in Phase 14 rather than assumed.

---

## 12. UI/UX Design System

The full token set is in `design/tokens.json`; principles are in `docs/DESIGN_SYSTEM.md`.

The colors below were **sampled from the owner-supplied references** (`docs/brand/references/`):

| Token | Value | Source |
|---|---|---|
| `color.primary` | `#23978E` | dashboard icon circles |
| `color.primary-pattern` | `#319F96` | teal pattern background |
| `color.primary-dark` | `#147D76` | dashboard header bar |
| `color.primary-soft` | `#EAF5F4` | tolbazar.com feature icon backgrounds |
| `color.text` | `#1D1D1D` | charcoal titles |
| `color.text-muted` | `#919191` | secondary text |
| `color.surface` | `#FFFFFF` | cards |
| `color.background` | `#F5F5F5` | app background |
| `color.success` | `#439D53` | "success" badge |
| `color.pending` | orange `#E8912D` (proposed) | none supplied; needs owner approval |
| `color.danger` | red `#D03F3F` (proposed; was #D64545, darkened for AA contrast in Phase 6) | none supplied; needs owner approval |

---

## 13. External Integrations — Verification Gate

No provider is considered available until its commercial agreement, API access and sandbox test are confirmed by the owner.

| Integration | Candidate(s) — to verify | Fallback |
|---|---|---|
| Online payments | Afghan mobile-money / bank gateways (owner to name contracted providers) | COD only |
| SMS OTP | Local aggregator or international SMS API with proven Afghan delivery | none: OTP **requires** a working provider before launch |
| Push | Firebase Cloud Messaging | SMS for critical events |
| Email | Transactional SMTP/API provider | none needed |
| WhatsApp | WhatsApp Business Platform (only if approved for the business) | SMS |
| Maps | OSM tiles via a commercial tile host or self-hosted; Google Maps if coverage/billing confirmed | none |
| Object storage/CDN | Any S3-compatible provider (owner to choose) | local disk on VPS (dev/pilot only) |

Each provider sits behind an interface (`PaymentGateway`, `SmsSender`, `PushSender`, `MapGeocoder`), so swapping one is configuration, not a rewrite.
