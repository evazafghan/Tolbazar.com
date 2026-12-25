# TolBazar — Vendor website (Phase 15, part 1)

> Status: design, 2026-12-13. The owner decided on 2026-12-13 that the vendor website is built first in Phase 15,
> before the production work, because no phase had delivered vendor screens and a pilot cannot run without them.
> The vendor Flutter app follows after the pilot.

## 1. Who uses it

Store businesses (B2C) selling on TolBazar, and their teams. Roles come from `business_members.role` and the API's
ability matrix (`backend/app/Modules/Vendor/Services/VendorAccess.php`):

| Role | Can |
|---|---|
| owner | everything, including legal details, verification documents, submitting the application and requesting payouts |
| manager | stores, products, stock, discounts, orders (including cancelling), team (staff only), store drivers, finance statement, replying to ratings |
| staff | view stores, products, stock and discounts; handle orders (accept, prepare, ready, hand over); view ratings |

The website hides what a role cannot do. The API still checks every request (`403 VENDOR_ROLE_FORBIDDEN`), and another
business's data answers 404 (rule 8), so hiding is convenience, not security.

Many owners run a shop from a phone. Every screen works at 360 px wide in ps / fa (right to left) and en, using
the shared design tokens and UI package (rules: logical CSS only, Arabic-script line height 1.7).

## 2. Website (`web/apps/vendor`, `vendor.tolbazar.com`)

Next.js (same stack as the customer and admin sites). Pages render on the server; the browser never holds the API
token (ADR-11).

### 2.1 Sign-in (backend app `web_vendor`, token life 7 days)

- **Phone + SMS code** (`/auth/otp/request`, `/auth/otp/verify`): for applicants and staff.
- **Password + second factor** (`/auth/password/login`, `/auth/two-factor/verify`): required for owners and managers.
  The second factor is the authenticator app when enrolled, else an SMS code (`method` in the challenge).
- An owner or manager who tries the SMS route gets `403 PASSWORD_LOGIN_REQUIRED`; the page switches to the password
  form with the phone filled in.
- An applicant without a password is asked to set one (`PUT /me/password`) before applying, because they become the
  owner and will need it next time.
- Token in an HttpOnly, SameSite=Strict cookie (`__Host-tb_vendor`); challenge id in a second short-lived cookie.
- Idle sign-out after **12 hours** (`SECURITY_POLICY.md`), never past the token's own expiry. Sign out revokes the token.

### 2.2 Business context

A person can belong to several businesses and have pending invitations. After sign-in:
- no business and no invitation → the apply page;
- invitations → accept or decline (`/vendor/invitations`);
- one business → its home; several → a chooser. The chosen business is in the URL (`/ps/b/{business}/…`),
  so links can be shared within the team and nothing depends on hidden state.

### 2.3 Screens

| Area | Screens | API |
|---|---|---|
| Apply | business details (legal name, display name ps/fa/en, type, licence, tax number, phone, province, address); upload verification documents; submit; status with the reviewer's reason; fix and resubmit | `/vendor/businesses`, `…/documents`, `…/submit` |
| Home | business status, what is missing before selling (approval, an active store, a product with stock), today's orders to handle | business, stores, orders |
| Stores | list; create and edit (name ps/fa/en, phone, province, address, map pin as numbers, pickup / TolBazar delivery / own delivery, minimum order, preparation time); weekly hours; own-delivery fees; open / pause; store staff | `…/stores…` |
| Products | list with review status; create and edit (category, name and description ps/fa/en, category attributes); images (upload, order, delete); variants; submit for review; archive / restore | `…/products…` |
| Stock and prices | per store: offers (variant, price, compare-at price, maximum per order, low-stock threshold, on / off; enquiry-only comes from the category's vertical, not the offer), stock in / returned / damaged / adjusted with a reason, or a stock count, movement history, low-stock filter | `…/stores/{s}/offers…` |
| Discounts | list, create, edit, end | `…/discounts…` |
| Orders | list by status (new, preparing, ready, out, done, cancelled); detail with items, customer note, fulfilment; actions: accept / reject, preparing, ready (or ready for pickup), confirm pickup with the customer's code, cancel; returns: accept / reject; TolBazar delivery: follow the job, redispatch; own delivery: assign a store driver | `…/orders…`, `…/delivery…` |
| Team | members and roles, invite by phone, change role, remove (owners: managers and staff; managers: staff) | `…/members…` |
| Store drivers | the store's own drivers (`vendor_drivers`, never the platform `drivers`, rule 7): add, edit, deactivate | `…/drivers…` |
| Money | statement (sales, commission, payouts, balance), request a payout (owner) | `…/finance…` |
| Ratings | customers' ratings of the business, reply | `…/ratings…` |
| Account | name, password, sign out everywhere | `/me`, `/me/password`, `/auth/logout-all` |

Money is shown with the shared formatter (minor units, rule 9) and typed in afghanis; the site converts to minor units
before sending. Commission, Stars and delivery-fee rules are never typed or computed here (rule 5): the site shows what
the API returns.

## 3. API

No new backend endpoints are planned: the vendor API (Phases 4–10) covers every screen. Gaps found while building are
added to the backend first, with tests, and listed in §6.

Contracts: `web/packages/api-client/src/vendor.ts` (Zod schemas of the responses the site reads), checked against
responses recorded from the real backend (`recordFixture`, `RECORD_FIXTURES=1`) by the package's contract tests.

## 4. Security

- Same headers as the other sites (CSP, `frame-ancestors 'none'`, nosniff, COOP/CORP same-origin), `noindex`
  (vendor screens are private), pages never cached (`Cache-Control: no-store`).
- Every form posts to a server action on the same origin; mutating routes check `Origin`.
- Document and image uploads go through the website to the API with the user's token; size and type limits are the
  API's (documents: PDF/JPEG/PNG/WebP ≤ 10 MB, type detected from content).
- `Idempotency-Key` on money endpoints (payout request), generated per submitted form.

## 5. Tests

- Unit (Vitest): session cookie, money input parsing, role-based navigation.
- Contract (api-client): every vendor schema against its recorded fixture.
- Browser (Playwright, real API seeded by `web/apps/vendor/e2e/backend.sh`): scenario 2 (a vendor applies, uploads a
  document and submits; admin approval is seeded), a store opened and a product with stock made sellable, an order
  accepted and handed over with the pickup code, a staff member who cannot see money or team, a manager blocked from
  SMS sign-in, Pashto and Dari at phone width without sideways scrolling, security headers.

## 6. What is built

See also `DEVELOPMENT_STATUS.md` §P15.

**Part 1 (2026-12-13): sign-in, business context, apply.**
- Sign-in as in §2.1: SMS code; password + second factor (the challenge says `totp` or `sms`); `PASSWORD_LOGIN_REQUIRED`
  moves an owner or manager to the password step with the phone filled in. Session cookie `__Host-tb_vendor`
  (`<expiry>.<token>`), 12-hour idle window slid by `src/proxy.ts` (`VENDOR_IDLE_MINUTES`, default 720), never past
  the token's own expiry; sign out revokes the token, "sign out everywhere" revokes them all.
- Start page (§2.2): no business and no invitation → apply; one business → its home; otherwise invitations
  (accept / decline) and a chooser. A business's pages live under `/{locale}/b/{business}`; another business answers
  404 (`currentBusiness`), as the API does.
- Apply: password first when the account has none, then business details; then documents (upload through a server
  action, max 10 MB; opened through `/files/{business}/{document}` with `nosniff` and a locked-down CSP) and submit.
  Business details page with legal fields locked under review / approval and for non-owners; staff see it read-only.
  Home shows the status in words, the reviewer's reason and a checklist.
- Account: name, set or change password, sign out everywhere.
- Roles: `src/lib/roles.ts` copies `VendorAccess::MATRIX`; a unit test fails if the two differ.
- API errors: vendor wording (`vendor.error.*`), then shared wording, then the API's localized title for 4xx, else a
  generic message; a field the API refuses is marked and focused, typed values stay.

**Gap closed in the backend:** `GET /me` returns `has_password` (boolean), so the site knows whether to ask for the
current password and whether an applicant must set one first. No new endpoints.

**Known limits of part 1:** the browser's own file picker text ("Choose file") follows the browser language, not the
site's.

**Part 2 (2026-12-13): stores, products, stock and prices, discounts.**
- Stores: list and create (`/b/{business}/stores`); a store's page has status (open, pause, close for good), opening
  hours (7 days, Saturday first, Kabul time; a close before the open runs past midnight), own delivery (vendor
  drivers: flat fee or base + per km, free-over amount, range, delivery time — from `vendor_delivery_settings`, never
  hardcoded) and details. Location is typed as latitude / longitude: no third-party map is loaded. Opening a store
  that is not ready shows what is still missing (`STORE_NOT_READY.missing`).
- Products: list with search and status filter; new product in two steps (category, then details with the category's
  attributes); a product's page has review actions (send, archive, restore, delete, by status; `PRODUCT_NOT_READY`
  lists what is missing), photos (upload, remove; shown from the media origin), variants (options typed as
  "name: value", main, stop selling, remove) and details. Editing an approved product warns that it goes back to review.
- Stock and prices (`/b/{business}/stores/{store}/stock`): items the store sells with price (discounted price when a
  discount applies), available stock and a low-stock filter; sell a new item with a starting stock; an item's page
  takes stock in / out (a reason is required except for received stock), a counted total (sent with
  `expected_version`: if stock changed since the page loaded, e.g. an order came in, it is refused and the person
  counts again), price and selling rules, and the movement history. Amounts are typed in afghanis (Pashto / Dari
  digits allowed) and sent as integer puls.
- Discounts: list, create (whole business, a store or a product; percent or amount; start / end in Kabul time),
  change, remove (a used discount is kept: turn it off).
- Edit forms read `?include_translations=1`, so all three languages are shown and kept.
- Every page under a business checks the record through the API: another business's store, stock item or product
  answers 404 (browser test).

**Known limits of part 2:** products in real-estate, vehicle and handicraft categories need extra details; the
website lists only general categories for new products and shows those products' details read-only (part 3). Product
lists are read up to 500 items for names next to stock and discounts. Orders, team, drivers, money and ratings come in
part 3.

**Part 3a (2026-12-13): orders, deliveries, the business's own drivers.**
- Orders (`/b/{business}/orders`): newest first, filter by status and store; a row shows the accept-by time of a new
  order (after it the API declines the order on the store's behalf). An order's page has what was ordered and the
  totals, the customer's note, the delivery address (own delivery only: the API shares it with the delivering store
  alone, with a map link that opens outside the site), refunds and the history (who changed what, when).
- "What to do next" shows exactly the order's `allowed_actions`, filtered by role (`orders.fulfil` for accept, prepare,
  ready, hand over; `orders.cancel` for cancel and returns, so staff do not see those): decline with a reason
  (free text needed for "other"), cancel with a reason the customer sees (5–500 characters), hand over a pickup order
  with the customer's 6-digit code (Pashto / Dari digits read), accept a return (restock or not; a cash refund of the
  order total is recorded) or refuse it with a reason. A step the order can no longer take (someone else moved it)
  says so and the page shows the new state.
- Delivery on the order page: status, driver, cash to collect, fee, distance. Own delivery: a ready order is given to
  one of the business's active drivers, or to another one until it is picked up. TolBazar delivery: after a failed
  delivery the store asks for a courier again.
- Deliveries (`/b/{business}/deliveries`): the business's delivery jobs with status filter.
- Drivers (`/b/{business}/drivers`, owner and manager): the business's own drivers (`vendor_drivers`, never TolBazar's
  couriers, CLAUDE.md rule 7): add by mobile number, name and vehicle; rename, change vehicle, stop / start using
  (refused while the driver is delivering).
- Browser tests place real orders through the public API (a fresh test customer, TEST DATA in the `*_e2e` database)
  and take them through accept → ready → driver, decline, and pickup with the code; staff cannot cancel; another
  business's owner gets 404 for the orders. The demo owner signs in once in that file: the API allows 5 SMS codes per
  number per hour, shared by all the vendor browser tests.

**Known limits of part 3a:** the delivery job of a ready order is opened by the outbox worker; until it runs, the
page says the delivery has not started (giving the order to a driver opens it at once). Deliveries show the latest
100 jobs (the API returns no more and has no paging). Team, store staff, money, ratings, the special-category
product details and the ZAP scan of the vendor site followed in part 3b.

**Part 3b (2026-12-15): team, store staff, money, ratings, property / vehicle / handicraft details, ZAP.**
- Team (`/b/{business}/team`, owner and manager; staff get 404): members and open invitations with role, status and
  join date. Invite by mobile number (the person accepts after signing in); owners invite, re-role and remove managers
  and staff, managers only staff (the API refuses anything else with `VENDOR_ROLE_FORBIDDEN`); owners are never
  changed here. Removing an invited person cancels the invitation.
- Store staff (card on the store page): who works at the store as store manager, cashier or packer; owners and
  managers assign active members and remove them.
- Money (`/b/{business}/money`, owner and manager; staff get 404): what is available to pay out, what TolBazar owes,
  commission the business owes on cash it collected itself (subtracted from what is available), totals, the latest 100
  settled sales and the payouts with status, commission netted and payment reference. Only the owner asks for a payout
  (amount in afghanis, sent as puls). The page renders a fresh nonce; the `Idempotency-Key` is a hash of the nonce
  and what was asked, so a double click never asks twice and a corrected amount after a refusal is a new request (the
  API stores refusals under their key too). The site never computes amounts: they all come from the ledger.
- Ratings (`/b/{business}/ratings`, every role): customers' 1–5 ratings of the stores with topic scores, comment and
  moderation status, by store, with paging; owners and managers post the one public reply (≤ 1000 characters, no
  contact details). Feedback only: nothing on these pages touches Stars (CLAUDE.md rule 6).
- Products: real-estate, vehicle and handicraft categories can now be chosen; their form adds the category's details
  (inputs named `details.<field>`, as the API names a refused field) and says that property and vehicles are sold by
  enquiry. Saved details are edited on the product's page (the VIN stays private to the business). Grocery and
  restaurant-food categories are ordinary products (the API asks for no extra details) and are offered like general ones
  (`isListable` in `src/lib/verticals.ts`; a unit test checks it covers every category kind the API knows).
- ZAP: the `zap` CI workflow also scans the vendor sign-in page (the signed-in pages need an SMS code).
- Browser tests (`e2e/team.spec.ts`, second demo owner): invite a new staff member, who signs in, accepts and sees
  ratings but gets 404 for team and money; give them a store role and take it away; remove them; money and ratings
  pages; a handicraft product refused until it is confirmed handmade, then created and edited; a grocery product created
  and renamed with no extra details; the property form's "Sale or rent" field in en and ps; Pashto at phone width.
  The first business's staff get 404 for its team and money, and the second business's owner gets 404 for the first
  business's team, money and ratings.

**Known limits of part 3b:** a rating can only be given once an order is completed (after the return window), and a
payout needs settled sales, so the browser tests see these pages empty; the reply and payout flows are covered by
`tests/Feature/Vendor/VendorTeamMoneyFixturesTest.php` and the API-client contracts. Ratings and payouts have no
search or date filter.
