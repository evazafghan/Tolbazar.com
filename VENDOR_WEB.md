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
site's. Stores, products, stock, discounts, orders, team, drivers, money and ratings come in parts 2 and 3.
