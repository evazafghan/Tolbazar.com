# TolBazar — API Contract (v1)

> Phase 1 contract design, updated in Phase 3. **Implemented so far: §3.1 Identity (except KYC uploads), `GET /geo/provinces`, §3.2 Vendor & stores (except vendor drivers) and admin vendor review.** The machine-readable spec is generated from code into `backend/openapi/openapi.json` (OpenAPI 3.1). CI fails when the committed spec is stale.

## 1. Conventions

| Item | Rule |
|---|---|
| Base URL | `https://api.tolbazar.com/api/v1` |
| Versioning | URI major version (`/v1`). Additive changes only within a version; breaking change → `/v2` with ≥ 6 months overlap for mobile apps. `Sunset` header on deprecated routes |
| Format | JSON, `Content-Type: application/json`, gzip/br compression |
| IDs | Public `uuid` only (never internal integer ids) |
| Money | `{"amount": 110000, "currency": "AFN", "formatted": "۱٬۱۰۰ ؋"}`. `amount` in minor units (puls) |
| Time | ISO-8601 UTC (`2026-12-01T09:00:00Z`); client renders in Asia/Kabul + Solar Hijri |
| Language | `Accept-Language: ps-AF \| fa-AF \| en`. Translatable fields are returned resolved, with `?include_translations=1` for editors |
| Auth | `Authorization: Bearer <sanctum token>` (mobile and BFF server-side) |
| App identity | `X-Client: customer-app/1.4.0 (android 10)` (min-version enforcement → `426 Upgrade Required`) |
| Idempotency | `Idempotency-Key: <uuid>` **required** on: place order, payments, bids, redemptions, payouts, refunds. Replays return the original response |
| Pagination | Cursor: `?cursor=…&limit=20` (max 100) → `meta.next_cursor` |
| Filtering | `?filter[category]=electronics&filter[price_min]=1000&sort=-created_at` |
| Conditional GET | `ETag` / `If-None-Match` on catalog reads (saves bandwidth) |
| Rate limits | `X-RateLimit-Limit/Remaining`, `429` + `Retry-After` |

### Envelope

```json
{ "data": { ... } | [ ... ], "meta": { "next_cursor": "…" } }
```

### Errors

RFC 9457 problem details:

```json
{
  "type": "https://api.tolbazar.com/problems/validation",
  "title": "The given data was invalid.",
  "status": 422,
  "code": "VALIDATION_FAILED",
  "errors": { "amount": ["BID_BELOW_MINIMUM"] },
  "trace_id": "01JD…"
}
```

`code` and the error keys are stable machine codes; the apps localize them.

Status codes:
- 400 malformed
- 401 unauthenticated
- 403 forbidden (policy)
- 404 not found (also used instead of 403 for cross-tenant resources, so existence isn't leaked)
- 409 state conflict (e.g. `AUCTION_CLOSED`, `STOCK_CHANGED`)
- 422 validation
- 426 app too old
- 429 rate limited

## 2. Authentication Architecture

```mermaid
sequenceDiagram
  participant App as App / BFF
  participant API
  participant SMS
  App->>API: POST /auth/otp/request {phone, purpose}
  API->>API: rate-limit (phone + IP + device), store hash(code), TTL 5 min
  API->>SMS: send code
  App->>API: POST /auth/otp/verify {phone, code, device}
  API->>API: ≤5 attempts, constant-time compare, consume
  API-->>App: {token, user, is_new_user}
  Note over App,API: Mobile stores token in secure storage.<br/>BFF stores it in an HttpOnly cookie; the browser never sees it.
```

- Tokens are per device, with abilities scoped by app:
  - customer-app: `customer:*`
  - vendor: `vendor:*` plus business scope
  - driver: `driver:*`
  - admin: `admin:*`
- Default lifetime: 60 days for mobile with sliding renewal; 12 h for admin.
- Admin and vendor owner/manager logins require password + OTP (2FA). Admin requires TOTP.
- Logout revokes the token. "Log out all devices" revokes every token.

## 3. Endpoint Catalogue

`[C]` customer · `[V]` vendor (business-scoped) · `[D]` platform driver · `[VD]` vendor driver · `[A]` admin · `[P]` public. Endpoints marked ⚡ require `Idempotency-Key`.

### 3.1 Identity
| Method | Path | Who | Purpose | Status |
|---|---|---|---|---|
| POST | `/auth/otp/request` | P | Send login code (`purpose`: `login`, or `register` as an alias). Same 202 response for known and unknown numbers | ✅ Phase 3 |
| POST | `/auth/otp/verify` | P | Verify code → token (`device.app`: `customer`, `web_customer`, `driver`). 201 when the account was just created | ✅ |
| POST | `/auth/password/login` | P | Staff password step → TOTP challenge (`web_admin` now; vendor staff in Phase 4) | ✅ |
| POST | `/auth/two-factor/verify` | P | Redeem challenge with TOTP → token | ✅ |
| POST | `/auth/logout`, `/auth/logout-all` | any | Revoke this token / every token | ✅ |
| GET/PATCH | `/me` | any | Account, profile, locale | ✅ |
| POST | `/me/phone/otp`, `/me/phone` | any | Change phone: code sent to the **new** number, then confirm | ✅ |
| GET/POST/PATCH/DELETE | `/me/addresses[/{uuid}]` | C | Addresses (pin + landmark + `province_code`) | ✅ |
| GET/DELETE | `/me/sessions[/{uuid}]` | any | Device sessions | ✅ |
| POST | `/me/push-tokens` | any | Register FCM token for this device session | ✅ |
| POST | `/me/verifications` | C/V/D | Upload KYC document (multipart, private) | Phase 5 (needs object storage) |
| GET | `/geo/provinces` | P | Provinces by ISO code (cached, ETag) | ✅ |
| GET | `/geo/provinces/{code}/districts` | P | Districts | when district data is sourced |

Identity error codes: `PHONE_INVALID` (validation), `OTP_INVALID` (+`attempts_remaining`), `OTP_EXPIRED`, `OTP_ATTEMPTS_EXCEEDED`, `OTP_RESEND_TOO_SOON`, `OTP_LIMIT_REACHED`, `INVALID_CREDENTIALS`, `ACCOUNT_SUSPENDED`, `ROLE_REQUIRED`, `TWO_FACTOR_NOT_ENROLLED`, `TWO_FACTOR_INVALID`, `TWO_FACTOR_ATTEMPTS_EXCEEDED`, `CHALLENGE_EXPIRED`, `PHONE_IN_USE`, `ADDRESS_LIMIT_REACHED`, `TOKEN_ABILITY_MISSING`, `UNAUTHENTICATED`, `NOT_FOUND`, `RATE_LIMITED`.

### 3.2 Vendor & stores (implemented in Phase 4)
All `/vendor/*` routes need a **vendor-app token** (`vendor:*`). Business-scoped routes are nested under `/vendor/businesses/{b}` and resolve the business **only through the caller's active membership**: not a member → `404`, member without the role → `403 VENDOR_ROLE_FORBIDDEN`. Roles: owner > manager > staff (matrix in `backend/app/Modules/Vendor/Services/VendorAccess.php`).

| Method | Path | Who | Purpose |
|---|---|---|---|
| GET/POST | `/vendor/businesses` | V | My businesses / apply (needs a password on the account → else `PASSWORD_REQUIRED`) |
| GET/PATCH | `/vendor/businesses/{b}` | V all / owner+manager | Profile. Legal fields (owner only) locked while `pending_review`/`approved`/`suspended` |
| POST | `/vendor/businesses/{b}/submit` | V owner | `draft`/`rejected` → `pending_review` (≥ 1 document) |
| GET/POST | `/vendor/businesses/{b}/documents` | V owner (+manager read) | Verification documents, multipart, PDF/JPEG/PNG/WebP ≤ 10 MB, type detected from content; private storage |
| GET | `/vendor/businesses/{b}/documents/{d}/file` | V owner+manager | Download |
| GET/POST/PATCH/DELETE | `/vendor/businesses/{b}/members[/{m}]` | V owner (managers: staff only) | Invite by phone (SMS), change role, remove |
| GET, POST `…/accept`, POST `…/decline` | `/vendor/invitations[/{m}]` | V | My invitations. Managers need a password to accept |
| GET/POST/PATCH | `/vendor/businesses/{b}/stores[/{s}]` | V | Branches; `status` draft/active/paused/closed. `active` needs approved business + 7-day hours + ≥ 1 fulfilment method (`409 STORE_NOT_READY` lists what's `missing`) |
| GET/PUT | `/vendor/businesses/{b}/stores/{s}/hours` | V | Weekly hours, weekday 0 = Saturday; past-midnight allowed |
| GET/PUT | `/vendor/businesses/{b}/stores/{s}/delivery-settings` | V | Vendor-run delivery: `flat` or `by_distance` fees, free-over threshold, radius, time window |
| GET/PUT/DELETE | `/vendor/businesses/{b}/stores/{s}/staff[/{m}]` | V | Assign members to a store (manager/cashier/packer) |
| GET | `/stores/{slug}` | P | Public storefront (active store of an approved business, else 404; ETag) |
| — | `/vendor/drivers` | V | **Phase 8** (Delivery), with the vendor-driver app mode |

Vendor-app sign-in: SMS code for staff and applicants; **owners and managers must use `/auth/password/login` + second factor** (TOTP if enrolled, else an SMS code; `403 PASSWORD_LOGIN_REQUIRED` otherwise). `PUT /me/password` sets/changes the password (changing signs out other devices).

#### Admin: vendor review (Phase 4)
Admin token + `businesses.review` permission (`admin_super`, `admin_ops`). All writes audited and published as outbox events (`vendor.business_*`).

| Method | Path | Purpose |
|---|---|---|
| GET | `/admin/businesses?status=pending_review&cursor=` | Review queue (oldest first) |
| GET | `/admin/businesses/{b}` | Details + documents |
| POST | `/admin/businesses/{b}/approve` \| `reject` \| `suspend` \| `reinstate` | Status changes (`reason` required for reject/suspend) |
| POST | `/admin/businesses/{b}/documents/{d}/review` | Mark document approved/rejected |
| GET | `/admin/businesses/{b}/documents/{d}/file` | View document (access audited) |

### 3.3 Catalog & inventory (implemented in Phase 5)
Same vendor rules as 3.2: business-scoped, another business's resources are `404`. Abilities: `catalog.*`, `inventory.*`, `discounts.*` (view: owner/manager/staff; manage: owner/manager). Money is **integer minor units** (`price_amount: 2500000` = AFN 25,000); responses add `{amount, currency, formatted}`.

| Method | Path | Who | Purpose |
|---|---|---|---|
| GET | `/categories` | P | Active category tree (ETag) |
| GET | `/categories/{slug}` | P | Category + breadcrumb + children + attribute definitions (inherited) |
| GET | `/products?q=&category=&province=&min_price=&max_price=&in_stock=&condition=&sort=&page=&per_page=` | P | Search listings (one per store + product). `sort`: relevance, price_asc, price_desc, newest. Meilisearch in production |
| GET | `/products/{uuid}` | P | Product content + every visible offer (cheapest in stock first); 404 if no active store of an approved business sells it |
| GET | `/stores/{slug}/products` | P | Listings of one public store (same filters) |
| GET/POST | `/vendor/businesses/{b}/products` | V | List (status, q, cursor) / create draft (optional `variants[]`, else one default variant) |
| GET/PATCH/DELETE | `/vendor/businesses/{b}/products/{p}` | V | Edit (approved + reviewed fields → back to `pending_review`; `409 PRODUCT_UNDER_REVIEW` while in review). Delete only draft/rejected/archived (soft) |
| POST | `…/products/{p}/submit` \| `archive` \| `restore` | V | Workflow. `409 PRODUCT_NOT_READY` lists `missing`: business_approved, active_category, variant, image, required_attributes |
| POST/PATCH/DELETE | `…/products/{p}/variants[/{v}]` | V | SKU, attributes, barcode, weight, default, active. Delete refused if sold (`VARIANT_HAS_OFFERS`) |
| POST/PATCH/DELETE | `…/products/{p}/images[/{i}]` | V | Multipart `image` (JPEG/PNG/WebP ≤ 8 MB, ≥ 300 px) → WebP 320/800/1600 (+AVIF if supported); alt text, order |
| GET/POST | `/vendor/businesses/{b}/stores/{s}/offers` | V | Offers of a store (`low_stock`, `is_active`, `product_uuid`) / sell a variant: `price_amount`, `compare_at_amount`, `max_per_order`, `track_stock`, `low_stock_threshold`, `initial_stock` |
| GET/PATCH | `…/offers/{o}` | V | Price and settings (stock counts only via `/stock`) |
| POST | `…/offers/{o}/stock` | V owner+manager | `{type: receive\|return\|damage\|adjust, qty}` or `{set_on_hand}`; optional `expected_version` (`409 STOCK_VERSION_CONFLICT`) |
| GET | `…/offers/{o}/movements` | V | Stock ledger (cursor) |
| GET/POST/PATCH/DELETE | `/vendor/businesses/{b}/discounts[/{d}]` | V | `scope`: business, store, category, product, variant (+`scope_uuid`); `type`: percent (basis points) or fixed (minor units); window, `max_uses`. Best single discount applies |
| GET/POST/DELETE | `/me/wishlist[/{uuid}]` | C | **Phase 6** (customer app) |

#### Admin: catalog (Phase 5)
| Method | Path | Permission | Purpose |
|---|---|---|---|
| GET/POST | `/admin/categories` | `categories.manage` | All categories (incl. inactive, all translations) / create (`parent_uuid`, max depth 3) |
| GET/PATCH | `/admin/categories/{c}` | `categories.manage` | Edit, move, deactivate, `commission_bps_default` |
| POST/PATCH/DELETE | `/admin/categories/{c}/attributes[/{a}]` | `categories.manage` | Attribute definitions |
| GET | `/admin/products?status=pending_review&cursor=` | `products.review` | Review queue (oldest submission first) |
| GET | `/admin/products/{p}` | `products.review` | Details + business + review history |
| POST | `/admin/products/{p}/approve` \| `reject` | `products.review` | Decision (`reason` required to reject); audited, outbox `catalog.product_status_changed` |

### 3.4 Cart, checkout, orders
Cart and wishlist were implemented in Phase 6, checkout and orders in Phase 7.

| Method | Path | Who | Purpose |
|---|---|---|---|
| POST | `/cart` | C/guest | Guest: create a cart and get `cart_token` once (201); signed-in customer: their account cart |
| GET | `/cart` | C/guest | Cart grouped by store, live prices, per-line `issues` (`UNAVAILABLE`, `INSUFFICIENT_STOCK`, `QUANTITY_LIMIT`), per-store `min_order` / `meets_min_order` |
| PUT | `/cart/items/{offer}` | C/guest | Set quantity (`qty` 0–999; 0 removes). `409 OFFER_UNAVAILABLE` / `INSUFFICIENT_STOCK` / `QUANTITY_LIMIT` / `CART_FULL` |
| DELETE | `/cart/items/{offer}`, `/cart/items` | C/guest | Remove one line / clear |
| POST | `/cart/merge` | C | Merge a guest cart (`cart_token`) into the account cart after sign-in; quantities are summed and capped; the guest cart is deleted |
| GET | `/me/wishlist` | C | Saved offers with live listing (`listing: null`, `available: false` when hidden) |
| PUT / DELETE | `/me/wishlist/{offer}` | C | Save (idempotent, 204, max 500) / remove |

Guests send `X-Cart-Token`; only its SHA-256 is stored. A bearer token on cart routes must carry a `customer:*` ability (vendor/admin tokens → `403 TOKEN_ABILITY_MISSING`). Guest carts idle for 30 days are pruned daily (`cart:prune-guests`).

**Checkout and orders (implemented in Phase 7).**

| Method | Path | Who | Purpose |
|---|---|---|---|
| POST | `/checkout/quote` | C | Price the account cart live: per-store groups, items, fulfilment `options` (method, available, fee, ETA, reason), chosen method, totals, `placeable`, `issues`; returns `quote_id` (valid 15 min) |
| POST ⚡ | `/orders` | C | Place the order from a placeable quote. **`Idempotency-Key` required** |
| GET | `/orders`, `/orders/{uuid}` | C | Parent order with its vendor orders, items, pickup code, history, `can_cancel`, `can_request_return`, `return_deadline`, refunds |
| POST | `/orders/{uuid}/vendor-orders/{vo}/cancel` | C | Cancel a vendor order before the store accepts it (`reason`) |
| POST | `/orders/{uuid}/vendor-orders/{vo}/return` | C | Request a return within the return window (`reason`, 5–500 characters) |
| GET | `/vendor/businesses/{b}/orders?status=&store=` | V `orders.view` | The business's vendor orders only |
| GET | `/vendor/businesses/{b}/orders/{vo}` | V `orders.view` | Detail with `allowed_actions`; delivery address only for `vendor_delivery` |
| POST | `/vendor/businesses/{b}/orders/{vo}/{accept\|reject\|preparing\|ready\|ready-for-pickup}` | V `orders.fulfil` | Transitions (`reject` needs `reason`) |
| POST | `/vendor/businesses/{b}/orders/{vo}/pickup-confirm` | V `orders.fulfil` | `code` the customer shows; 5 wrong codes → `429 PICKUP_CODE_LOCKED` |
| POST | `/vendor/businesses/{b}/orders/{vo}/{cancel\|accept-return\|reject-return}` | V `orders.cancel` | Cancel after acceptance (restocks); decide a return (`restock` flag on accept) |

Assigning a vendor driver and platform delivery come in Phase 8.

`POST /checkout/quote` request:

```json
{
  "address_id": "0193…",
  "fulfillment": [{"store": "…A", "method": "vendor_delivery"}, {"store": "…C", "method": "pickup"}],
  "stars_to_redeem": 0
}
```

`POST /orders` request (the address and methods are fixed by the quote):

```json
{"quote_id": "0193…", "payment_method": "cod", "note": "Call before arriving"}
```

Errors: `422 CART_EMPTY`, `404 ADDRESS_NOT_FOUND` / `QUOTE_NOT_FOUND`, `422 PAYMENT_METHOD_UNAVAILABLE` (only `cod` in Phase 7), `422 STARS_NOT_AVAILABLE`, `422 QUOTE_NOT_PLACEABLE`, `409 QUOTE_EXPIRED` / `STOCK_CHANGED` / `PRICE_CHANGED` / `QUOTE_ALREADY_PLACED` (the client must re-quote), `409 TRANSITION_NOT_ALLOWED`, `409 ORDER_EXPIRED`, `409 CANCEL_NOT_ALLOWED`, `409 RETURN_NOT_ALLOWED` / `RETURN_WINDOW_CLOSED`, `422 PICKUP_CODE_INVALID`.

Idempotency (all ⚡ endpoints): the key is 16–64 characters `[A-Za-z0-9_-]`, scoped to the user and route, kept 24 h. The same key and body replays the stored response with `Idempotent-Replayed: true`; a different body is `422 IDEMPOTENCY_KEY_REUSED`; a request still running is `409 IDEMPOTENCY_IN_PROGRESS`; a missing key is `400 IDEMPOTENCY_KEY_REQUIRED`.

### 3.5 Delivery (implemented in Phase 8; design: `DELIVERY_ENGINE.md`)
C = customer token, D = platform driver, VD = vendor driver (both use the Driver app, ability `driver:*`),
V = vendor member (ability in brackets), A = admin (permission in brackets).

| Method | Path | Who | Purpose |
|---|---|---|---|
| GET / POST | `/driver-application` | C | My application / apply (again after a rejection). `409 DRIVER_APPLICATION_EXISTS` |
| POST | `/driver-application/documents` | C | Multipart `type` (national_id, licence, vehicle_registration, photo) + `file` (PDF/JPEG/PNG/WebP, 10 MB) |
| GET | `/orders/{order}/vendor-orders/{vo}/delivery` | C | Tracking: job status, courier first name + vehicle, position while on the way, **delivery code**, timeline |
| GET | `/driver/me` | D/VD | Platform profile and the businesses I drive for |
| POST | `/driver/availability` | D | `{online}`; online needs a fresh position (`409 LOCATION_REQUIRED`) |
| POST | `/driver/locations` | D/VD | Up to 50 points `{lat,lng,accuracy_m?,recorded_at}` → `202` |
| GET | `/driver/offers` | D | Pending offers (store, drop-off province, distance, earning, cash to collect; no recipient details) |
| POST | `/driver/offers/{uuid}/accept` \| `/reject` | D | First accept wins: `409 OFFER_TAKEN`; late: `409 OFFER_EXPIRED`; `409 DRIVER_AT_CAPACITY` |
| GET | `/driver/jobs[?status=active\|ended]`, `/driver/jobs/{uuid}` | D/VD | Own jobs only (another courier's job is `404`) |
| POST | `/driver/jobs/{uuid}/arrived-pickup` \| `picked-up` \| `arrived-dropoff` \| `release` | D/VD | Progress; `picked-up` moves the vendor order to `out_for_delivery`; `release` only before pickup |
| POST | `/driver/jobs/{uuid}/deliver` | D/VD | `{code}` (customer's 6 digits): `422 DELIVERY_CODE_INVALID` with `attempts_left`, `429 DELIVERY_CODE_LOCKED` after 5 |
| POST | `/driver/jobs/{uuid}/fail` | D/VD | After pickup: `{reason_code, note?}`; the vendor order goes back to `ready` |
| GET | `/driver/earnings` | D | Pending earnings and totals (payouts in Phase 9) |
| GET / POST | `/vendor/businesses/{b}/drivers` | V (`orders.fulfil` / `delivery.drivers.manage`) | List / add by mobile number |
| PATCH | `/vendor/businesses/{b}/drivers/{uuid}` | V (`delivery.drivers.manage`) | Name, vehicle, `active\|inactive` (`409 DRIVER_HAS_ACTIVE_JOB`) |
| GET | `/vendor/businesses/{b}/delivery-jobs` | V (`orders.view`) | The business's jobs (both modes) |
| GET | `/vendor/businesses/{b}/orders/{vo}/delivery` | V (`orders.view`) | Job of one vendor order |
| POST | `/vendor/businesses/{b}/orders/{vo}/delivery/assign` | V (`orders.fulfil`) | Vendor delivery: assign/reassign an own active driver before pickup |
| POST | `/vendor/businesses/{b}/orders/{vo}/delivery/redispatch` | V (`orders.fulfil`) | Platform delivery: ask for a courier again after a failed delivery |
| GET / POST / PATCH | `/admin/delivery-zones[/{uuid}]` | A (`delivery.rules`) | Zones as GeoJSON (Multi)Polygon |
| GET / POST | `/admin/delivery-fee-rules`, `POST …/{uuid}/deactivate` | A (`delivery.rules`) | Platform fee rules (never edited in place) |
| GET / POST | `/admin/drivers[?status=]`, `/{uuid}`, `/{uuid}/approve\|reject\|suspend\|reinstate`, `/{uuid}/documents/{doc}/review\|file` | A (`drivers.review`) | Driver review |
| GET / POST | `/admin/delivery-jobs[?escalated=1]`, `/{uuid}/assign` | A (`delivery.dispatch`) | Dispatch queue |

Every vendor route resolves the business through the caller's membership: another business's driver, order or job is `404`.

Realtime (Reverb, private channels, token-authorized; v1 polls the endpoints above until Reverb is deployed):
- `vendor-order.{uuid}`: customer and vendor
- `driver.{uuid}`: offers
- `auction.{uuid}`: public price ticks
- `user.{uuid}`: notifications

### 3.6 Payments & finance (implemented in Phase 9, cash only; design: `FINANCE_ENGINE.md`)
No payment provider is contracted, so `POST /payments` and provider webhooks are **not built**; orders are paid in cash
(delivery or pickup). ⚡ = `Idempotency-Key` required. Amounts are minor units (`{amount, currency, formatted}`).

| Method | Path | Who | Purpose |
|---|---|---|---|
| GET | `/vendor/businesses/{b}/finance/statement` | V owner, manager | Payable, commission owed, available for payout, totals, last 100 settled sales |
| GET | `/vendor/businesses/{b}/finance/payouts` | V owner, manager | The business's payouts |
| POST ⚡ | `/vendor/businesses/{b}/finance/payouts` | V owner | Ask for a payout ≤ available (`422 AMOUNT_EXCEEDS_BALANCE` with `available`) |
| GET | `/driver/earnings` | D | Adds `meta.balance.owed` and `meta.balance.cash_held` from the ledger |
| GET | `/admin/refunds?status=` | A `refunds.approve` | Refund requests |
| POST ⚡ | `/admin/refunds/{uuid}/approve` | A `refunds.approve` | Approve; above `finance.refund_second_approval_over` a second, different admin approves (`409 SECOND_APPROVER_REQUIRED`) |
| POST ⚡ | `/admin/refunds/{uuid}/pay` | A `refunds.approve` | Cash handed to the customer (TolBazar-delivered orders) |
| POST | `/admin/refunds/{uuid}/reject` | A `refunds.approve` | With a reason |
| GET | `/admin/finance/journal?type=&source_uuid=&before=`, `/admin/finance/journal/{uuid}` | A `finance.view` | Entries with lines, `reverses` / `reversed_by` |
| POST ⚡ | `/admin/finance/journal/{uuid}/reverse` | A `finance.operate` | Reversal entry with a reason (`409 ENTRY_ALREADY_REVERSED`, `ENTRY_IS_REVERSAL`) |
| GET | `/admin/finance/accounts?owner_type=&code=` | A `finance.view` | Accounts with natural balances |
| GET | `/admin/finance/commission-gaps` | A `finance.view` | Completed sales with no commission rule |
| GET / POST ⚡ | `/admin/finance/cod-remittances` | A `finance.view` / `finance.operate` | Driver cash hand-ins (≤ cash held) |
| GET / POST ⚡ | `/admin/finance/driver-payouts` | A `finance.view` / `finance.operate` | Driver payouts, method `cash` or `cod_offset` |
| POST ⚡ / POST | `/admin/finance/driver-payouts/{uuid}/pay`, `/reject` | A `finance.operate` | Paid by an admin other than the creator |
| GET | `/admin/finance/vendor-payouts?status=` | A `finance.view` | All businesses' payouts |
| POST ⚡ | `/admin/finance/vendor-payouts/{uuid}/approve`, `/pay` | A `finance.operate` | Payer ≠ approver; commission owed is netted |
| POST | `/admin/finance/vendor-payouts/{uuid}/reject` | A `finance.operate` | With a reason |
| GET | `/admin/finance/reconciliations?status=` | A `finance.view` | Nightly `ledger` and `cod_driver` results |
| POST | `/admin/finance/reconciliations/{uuid}/resolve` | A `finance.operate` | Close an open mismatch with notes (`409 RECONCILIATION_NOT_OPEN`) |
| GET | `/admin/finance/commission-rules?status=` | A `finance.view` | Rules with scope uuids |
| POST | `/admin/finance/commission-rules` | A `finance.rules` | Propose (`pending`): scope `global`/`category`/`business`, `rate_bps`, priority, validity, note |
| POST | `/admin/finance/commission-rules/{uuid}/approve`, `/reject`, `/retire` | A `finance.rules` | Approver ≠ proposer; retire ends an active rule (`409 RULE_STATUS_CONFLICT`) |

Deferred until a provider is contracted: `POST /payments`, `POST /webhooks/payments/{provider}`.

### 3.7 Auctions (C2C) (implemented in Phase 10, cash only; design: `AUCTION_ENGINE.md`)
P = public (a customer token is optional and adds `viewer`); C = customer; M = admin with `auctions.moderate`
(admin_super, admin_ops, admin_moderator). Drafts, auctions in review and rejected ones are 404 to everyone but their
seller; another seller's auction or a transaction of other people is 404.

| Method | Path | Who | Purpose |
|---|---|---|---|
| GET | `/auctions?status=live\|scheduled\|ended&category=&province=&seller=&q=&sort=&page=` | P | Browse (24 per page, `meta`); sort `ending_soon`, `newest`, `price_asc`, `price_desc`, `most_bids` |
| GET | `/auctions/{uuid}`, `/auctions/{uuid}/bids` | P | Detail; bid history with bidders masked as "Bidder N" (`is_you` for the viewer). The reserve amount is never shown, only `has_reserve` / `met`. Signed in: `viewer.is_seller`, `is_leading`, `has_bid` (with `is_leading` false: outbid), `watching` |
| GET | `/sellers/{uuid}` | P | Seller profile, live auctions, completed sales |
| GET / PUT | `/me/seller-profile` | C | Seller profile (display name, province, bio); needs a verified phone (`403 PHONE_NOT_VERIFIED`) |
| GET / POST | `/me/auctions[?status=]` | C | Own auctions / create a draft (`403 SELLER_PROFILE_REQUIRED`, `SELLER_SUSPENDED`) |
| GET / PATCH | `/me/auctions/{uuid}` | C | Detail with reserve amount / edit a draft (`409 AUCTION_STATUS_CONFLICT` otherwise) |
| POST / DELETE | `/me/auctions/{uuid}/images[/{image}]` | C | Photos of a draft (multipart `image`, up to `auctions.max_images`) |
| POST | `/me/auctions/{uuid}/submit` | C | To review: `422 AUCTION_IMAGE_REQUIRED`, `AUCTION_DURATION_INVALID`; `409 SELLER_AUCTION_LIMIT`, `SELLER_COMMISSION_OWED` (with `owed`) |
| POST | `/me/auctions/{uuid}/cancel` | C | Only without bids (`409 AUCTION_HAS_BIDS`) |
| POST ⚡ | `/auctions/{uuid}/bids` `{amount}` | C | `201`; `409 AUCTION_CLOSED`, `ALREADY_HIGHEST_BIDDER`; `422 BID_BELOW_MINIMUM` (with `minimum`), `BID_TOO_HIGH` (with `maximum`); `403 SELF_BID`, `PHONE_NOT_VERIFIED`, `ACCOUNT_NOT_ACTIVE`. 60 per minute |
| GET / PUT / DELETE | `/me/watchlist/auctions[/{uuid}]` | C | Watchlist |
| GET | `/me/auction-bids` | C | Auctions the caller bid on, with `my_highest_bid` and `viewer.is_leading` |
| GET | `/me/auction-transactions[?role=buyer\|seller]`, `/me/auction-transactions/{uuid}` | C | Won and sold auctions; the other party's name and phone; commission for the seller |
| POST | `/me/auction-transactions/{uuid}/handed-over` `{method: pickup\|seller_delivery}` | C seller | `422 FULFILLMENT_NOT_OFFERED`, `409 ALREADY_HANDED_OVER` |
| POST | `/me/auction-transactions/{uuid}/confirm-received` | C buyer | Completes the sale (commission is charged) |
| POST | `/me/auction-transactions/{uuid}/no-show` | C seller | After `payment_due_at` (`409 PAYMENT_NOT_YET_DUE`) → `payment_failed` |
| POST | `/me/auction-transactions/{uuid}/dispute` `{reason, description}` | C buyer | One dispute while awaiting fulfilment → `disputed` |
| GET | `/admin/auctions?status=`, `/admin/auctions/{uuid}` | M | Review queue (default `pending_review`); detail with reserve and flagged bids |
| POST | `/admin/auctions/{uuid}/approve`, `/reject {reason}`, `/cancel {reason}` | M | Moderation; cancel only without bids |
| POST | `/admin/auction-sellers/{uuid}/suspend {reason}`, `/reinstate` | M | Seller suspension stops new listings |
| GET / POST | `/admin/auction-disputes[?status=]`, `/admin/auction-disputes/{tx}/resolve {outcome: buyer\|seller, resolution}` | M | Seller → completed (commission charged); buyer → refunded |
| GET | `/admin/auction-bids/flagged` | M | Bids with shill-bidding signals (`shared_ip`, `shared_session_ip`, `new_account`) and the seller's `seller_profile` (uuid, name, status: the id the seller suspend / reinstate routes take) |
| GET / POST ⚡ | `/admin/finance/seller-commission-payments` `{seller_uuid, amount, note}` | A `finance.view` / `finance.operate` | Commission paid by a seller at the office (≤ owed, `422 AMOUNT_EXCEEDS_BALANCE`) |

`/admin/finance/commission-rules` takes `stream: product|auction`; auction rules are `global` or `category` only.

### 3.8 Stars (loyalty) (implemented in Phase 11; design: `STARS_ENGINE.md`)
| Method | Path | Who | Purpose |
|---|---|---|---|
| GET | `/me/stars` | C | Wallet: `available`, `pending`, `total_earned`, `total_redeemed`, `total_expired`, `frozen`, `expiring_soon {stars, first_at}` (within `STARS_EXPIRING_SOON_DAYS`) |
| GET | `/me/stars/transactions?cursor=` | C | History, newest first (`meta.next_cursor`); `note` only on admin awards and deductions |
| GET | `/stars/rewards` | public | Active rewards: cost in Stars, coupon value, minimum order, days valid, `in_stock` |
| POST ⚡ | `/me/stars/redemptions` `{reward}` | C | Redeem → 201 with the coupon. `409 STARS_INSUFFICIENT`, `STARS_WALLET_FROZEN`, `REWARD_OUT_OF_STOCK`; `404 REWARD_NOT_FOUND`. Throttled 20/min |
| GET | `/me/coupons?status=usable\|all` | C | The customer's coupons (`issued`, `used`, `expired`) |
| GET / POST | `/admin/stars/rules`, `/campaigns`, `/rewards` | A `stars.manage` | Proposals are `pending`; `…/{uuid}/approve` (a second admin, `409 SECOND_APPROVER_REQUIRED`), `/reject {reason}`, rules and rewards `/retire`, campaigns `/end` |
| GET / POST | `/admin/stars/adjustments` `{customer, direction: award\|deduct, stars, reason}` → `/approve`, `/reject {note}` | A (maker → checker) | Manual award (available at once, never expires) or deduction (`409 STARS_INSUFFICIENT`) |
| GET | `/admin/stars/wallets/{customer}` | A | Wallet and the last transactions with notes |
| POST | `/admin/stars/wallets/{customer}/freeze` `{reason}`, `/unfreeze` | A | Fraud hold: earnings stay pending, redemptions refused |
| GET | `/admin/stars/reconciliation` | A | Open differences between cached wallets, the ledger and lots |

Checkout: `POST /checkout/quote` accepts `coupon` (a coupon uuid). The quote returns `coupon {uuid, code, name, discount,
issue}` (null without one), `totals.stars_discount` and each store's `stars_discount` (split by goods subtotal; never
on delivery). A coupon `issue` (`COUPON_NOT_FOUND`, `COUPON_USED`, `COUPON_EXPIRED`, `COUPON_CURRENCY`,
`COUPON_MIN_ORDER`) is also in `issues`, so the quote is not placeable. Placing the order marks the coupon used in the same
transaction; it is returned to the customer only if every store order is cancelled. `stars_to_redeem` on `POST /orders`
stays refused (`STARS_NOT_AVAILABLE`): Stars are spent on rewards, not at checkout.

### 3.9 Ratings (feedback)
> **As built (Phase 12):** `RATING_SYSTEM.md` Part A. Ratings are 1–5 feedback, never Stars.

| Method | Path | Who | Purpose |
|---|---|---|---|
| GET | `/me/rating-opportunities` | C | Stores (completed store orders) and drivers (delivered jobs) still to rate, with `rate_by` |
| GET | `/me/ratings` | C | Own ratings, cursor pages; `can_edit`, `editable_until`, status |
| POST | `/ratings` | C | `vendor_order` (uuid), `subject` (`store`\|`driver`), `overall` 1–5, `scores{code: 1–5}`, `comment` ≤ 1000. 201; `409 RATING_EXISTS` returns the existing `rating` |
| PATCH | `/ratings/{uuid}` | the rater | `overall`, `scores`, `comment` within the edit window (`409 RATING_NOT_EDITABLE`) |
| POST | `/ratings/{uuid}/report` | C | `reason` (`spam`, `abusive`, `personal_info`, `fake`, `other`), `note`; once per user |
| GET | `/stores/{slug}/ratings` | P | Published ratings (rater as "First L."), replies; `meta.summary` = average, count, distribution, category averages |
| GET | `/driver/ratings` | TolBazar driver | Own summary only |
| GET | `/vendor/businesses/{b}/ratings` | V `ratings.view` | The business's store ratings (filter `store`); other business → 404 |
| POST | `/vendor/businesses/{b}/ratings/{uuid}/response` | V `ratings.respond` | One public reply (`body`); never a change to the rating |
| GET | `/admin/ratings` | A `ratings.moderate` | Filter `status`, `reported`; shows fraud reasons and open reports |
| POST | `/admin/ratings/{uuid}/{publish\|hide\|restore\|remove\|hide_response}` | A `ratings.moderate` | `reason` required; logged (append-only) and audited |
| POST | `/admin/ratings/{uuid}/reports/{resolve\|dismiss}` | A `ratings.moderate` | Close open reports |

Errors: `RATING_NOT_ELIGIBLE` 403, `RATING_OWN_STORE` 403, `RATING_WINDOW_CLOSED` 409, `RATING_EXISTS` 409,
`RATING_NOT_EDITABLE` 409, `RATING_REPORTED` 409, `RATING_RESPONSE_EXISTS` 409, `RATING_STATUS_CONFLICT` 409,
`RATING_COMMENT_CONTACT` 422, `RATING_CATEGORY_UNKNOWN` 422. Someone else's order or rating is 404.

### 3.10 Verticals (real estate, vehicles, handicrafts)
> **As built (Phase 12):** `RATING_SYSTEM.md` B1. Details are a `details` object (with `vertical`) on product and
> auction create/update and on detail responses; `category.vertical` tells which vertical applies.

| Method | Path | Who | Notes |
|---|---|---|---|
| GET | `/products`, `/auctions` | P | Filters `vertical`, `make`, `year_min`, `year_max`, `fuel`, `transmission`, `purpose`, `property_type`, `rooms_min`, `area_min` |
| GET | `/products/{uuid}` | P | `details`, `enquiry_only` (VIN never public) |
| GET | `/products/{uuid}/contact` | C | Enquiry-only products only (else 404): `stores[{uuid, slug, name, phone}]`; 30 per hour |

Errors: `OFFER_ENQUIRY_ONLY` 409 (cart), `AUCTION_DETAILS_REQUIRED` 422 (submit), `PRODUCT_NOT_READY` 409 with
`vertical_details` in `missing`; invalid details are 422 under `details.*`.

### 3.11 Specialized listings, support, notifications, admin
- `/listings` (C2C classifieds) **not built** (Phase 12 decision; owner review).
- `/support/tickets[/{uuid}/messages]`, `/disputes`.
- `/me/notifications`, `/me/notification-preferences`.
- `/admin/*`: users, businesses (approve/suspend), drivers (approve), products (moderate), categories, orders, auctions (moderate), commission rules, delivery fee rules, settings, feature flags, audit log, reports. Every admin write is audited.
- **Admin dashboard, reports, users, orders, audit log (implemented in Phase 13)**: endpoints, permissions and errors in `ADMIN_DASHBOARD.md` §3. Sign-in for the admin site: `POST /auth/password/login` with `device.app = web_admin`, then `POST /auth/two-factor/verify` with the TOTP code.

## 4. Authorization Model

Every controller action is backed by a Policy, plus tenant scoping:

| Actor | Scope rule (enforced in query scopes **and** policies, tested) |
|---|---|
| Customer | own orders, addresses, auctions, ratings, stars |
| Vendor member | `business_id IN (businesses where user is member)`; staff further limited to assigned stores |
| Platform driver | offers sent to them; jobs with an active assignment to them; address revealed only after accept |
| Vendor driver | jobs with `mode='vendor' AND business_id = their business AND assigned to them` |
| Admin | by permission (`orders.view`, `finance.approve`, …); finance and Stars approvals require a *different* admin than the requester |

Cross-tenant access returns **404**, not 403, to avoid leaking existence.
