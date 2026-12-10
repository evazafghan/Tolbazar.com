# TolBazar — Admin dashboard & analytics (Phase 13)

> Status: **design + as built** for Phase 13. The admin API for each area was built in its own phase
> (vendors 4, catalog 5, refunds 7, delivery 8, finance 9, auctions 10, Stars 11, ratings 12). Phase 13 adds the
> **admin web app** that uses it, the missing admin areas (users, orders, audit log), the dashboard and the reports.

## 1. Who uses it

| Role | Purpose | Permissions |
|---|---|---|
| `admin_super` | Owner / lead | all, and the only role that may change admin roles and read the audit log |
| `admin_ops` | Operations | businesses, products, categories, drivers, delivery rules and dispatch, auctions, ratings, Stars, users, orders, reports |
| `admin_finance` | Finance | finance (view, operate, rules), refunds, Stars, orders, reports |
| `admin_support` | Customer support | users, orders, ratings |
| `admin_moderator` | Content moderation | products, auctions, ratings |

Every admin role has `dashboard.view`. New permissions in Phase 13:

| Permission | Roles |
|---|---|
| `dashboard.view` | all admin roles |
| `reports.view` | super, ops, finance |
| `users.manage` | super, ops, support |
| `roles.manage` | super |
| `orders.view` | super, ops, finance, support |
| `audit.view` | super |

Default deny: a page or action is shown only when the signed-in admin has its permission, and the API checks it
again (the UI is never the control).

## 2. Admin web app (`web/apps/admin`, `admin.tolbazar.com`)

- Next.js + TypeScript + Tailwind with the shared `@tolbazar/ui`, `@tolbazar/tokens`, `@tolbazar/i18n` and
  `@tolbazar/api-client` packages. ps / fa / en, right to left for ps and fa, logical CSS properties only.
- **Sign-in**: password, then a TOTP code (`POST /auth/password/login` → `POST /auth/two-factor/verify`, app
  `web_admin`). Only users with an `admin_*` role can start; accounts are created with `identity:create-admin`.
- **Session**: the token lives only in an HttpOnly, `SameSite=Strict` cookie on the admin site. Idle timeout 30
  minutes (`SECURITY_POLICY.md`): every request slides a 30-minute cookie; the API token itself lasts at most 12 h.
- **Writes** are Next.js Server Actions (same-origin checked by Next) that call the API with the session token and
  show a localized result next to the action. The review screens of the older areas run only actions listed in one
  registry (`src/lib/areas.ts`: path, body field, `Idempotency-Key`), so the browser can never choose an API path. Every money, approval or role action asks for a reason where the API
  requires one, and the API writes the audit record.
- **Never cached**: every admin page renders per request (`no-store`); responses send `Cache-Control: no-store`
  and `X-Robots-Tag: noindex`.
- **Navigation** is built from `GET /admin/me` permissions.

### Screens

| Area | Screens | API (permission) |
|---|---|---|
| Dashboard | KPI tiles (today and 7 days: orders, goods sold, new customers), open work queues with counts, 14-day sales chart | `/admin/dashboard` (`dashboard.view`; KPIs need `reports.view`) |
| Reports | Sales by day / province / store / payment method for a date range, CSV download; finance summary | `/admin/reports/sales` (`reports.view`), `/admin/reports/finance` (`finance.view`) |
| Users | Search by phone / name / email / role / status; detail with roles, status, sessions and a link to their orders; suspend / reinstate (signs out every device); change admin roles (super only, never own) | `/admin/users` (`users.manage`, `roles.manage`) |
| Orders | Search by number or phone, status, dates; detail with store orders, items, history, refunds | `/admin/orders` (`orders.view`) |
| Businesses | Review queue, documents, approve / reject / suspend / reinstate | existing (`businesses.review`) |
| Products | Review queue, approve / reject | existing (`products.review`) |
| Categories | List, create, add attributes (editing later) | existing (`categories.manage`) |
| Drivers | Review queue, documents, approve / reject / suspend | existing (`drivers.review`) |
| Delivery | Fee rules, zones, unassigned jobs with manual assignment | existing (`delivery.rules`, `delivery.dispatch`) |
| Auctions | Review queue, approve / reject / cancel, flagged bids, disputes | existing (`auctions.moderate`) |
| Ratings | Held and reported ratings, publish / hide / remove, close reports | existing (`ratings.moderate`) |
| Refunds | Requested refunds, approve / reject / mark paid | existing (`refunds.approve`) |
| Finance | Commission rules (propose / approve), vendor and driver payouts, COD remittances, reconciliation issues, journal with reversal | existing (`finance.*`) |
| Stars | Rules, rewards, campaigns, manual adjustments (each needs a second admin), wallets, reconciliation | existing (`stars.manage`) |
| Audit log | Filter by actor, action, subject, dates | `/admin/audit-logs` (`audit.view`) |

## 3. New API (`/api/v1/admin`, token ability `admin:*`)

| Method | Path | Permission | Notes |
|---|---|---|---|
| GET | `/admin/me` | any admin role | user, roles, permissions |
| GET | `/admin/dashboard` | `dashboard.view` | `queues[]` (key, count) for the queues the caller may see; `kpis` only with `reports.view` |
| GET | `/admin/reports/sales` | `reports.view` | `from`, `to` (Kabul dates, ≤ 366 days); totals, `by_day`, `by_province`, `top_stores`, `by_payment_method`; `format=csv` |
| GET | `/admin/reports/finance` | `finance.view` | commission earned, delivery fees, refunds paid, Stars discounts, COD held by drivers, vendor payable, pending payouts |
| GET | `/admin/users` | `users.manage` | `q` (phone / name / email), `role`, `status`, cursor pages |
| GET | `/admin/users/{uuid}` | `users.manage` | roles, status, two-factor, active sessions (the admin app links to the user's orders) |
| POST | `/admin/users/{uuid}/suspend` | `users.manage` | `reason`; revokes all sessions; nobody acts on their own account; only a super admin acts on staff accounts (`FORBIDDEN`) |
| POST | `/admin/users/{uuid}/reinstate` | `users.manage` | `reason` |
| PUT | `/admin/users/{uuid}/roles` | `roles.manage` | `roles[]` (admin roles only; other roles kept), `reason`; not on own account; the last active super admin keeps the role; losing every admin role ends admin sessions |
| GET | `/admin/orders` | `orders.view` | `q` (order number or customer phone), `customer` (uuid), `status`, `from`, `to` (Kabul dates), cursor pages |
| GET | `/admin/orders/{uuid}` | `orders.view` | order with customer, address, store orders, items, commission, status history with actor and reason, refunds; never pickup codes |
| GET | `/admin/audit-logs` | `audit.view` | `actor` (uuid), `action` (prefix, e.g. `admin.`), `subject_type` (e.g. `user`), `from`, `to`, cursor pages; `before`/`after` as stored (secrets were redacted on write); no internal ids |

Errors: `ADMIN_SELF_ACTION` 409 (own account), `LAST_SUPER_ADMIN` 409, `USER_STATUS_CONFLICT` 409,
`REPORT_RANGE_TOO_LONG` 422. Unknown uuids are 404.

### Analytics rules
- Sales count **store orders** (`vendor_orders`) by `placed_at` in Asia/Kabul days; "goods sold" is the subtotal
  of store orders that are not cancelled or rejected; completed totals are reported separately. Money is integer
  minor units with currency, never floats.
- Finance figures come from the ledger (Finance contract), never from order rows.
- Reports read from the primary database in v1; with growth they move to a read replica (Phase 14 load tests decide).

## 4. Module boundaries

- `Admin` module (new): dashboard, reports, audit log. It depends only on contracts:
  `Orders\Contracts\SalesAnalytics`, `Finance\Contracts\FinanceSummary`, `Identity\Contracts\UserDirectory`
  (customer counts), `Vendor\Contracts\VendorTenancy` and `Geography\Contracts\GeoDirectory` (names), and the
  work-queue registry `Shared\Admin\WorkQueues`: each module registers the queues it owns with a permission and a
  count of its own rows, so the Admin module never queries another module's tables.
- Work queues: `businesses`, `products`, `drivers`, `delivery_escalated`, `auctions`, `auction_disputes`,
  `ratings_held`, `rating_reports`, `refunds`, `vendor_payouts`, `driver_payouts`, `commission_rules`,
  `finance_reconciliations`, `stars_approvals`, `stars_reconciliation`.
- Users admin lives in `Identity`; orders admin in `Orders`.

## 5. Tests
- Backend: every new endpoint has a permission test (each admin role allowed / refused as in §1, customer token
  refused, unknown uuid 404); self-action and last-super-admin guards; report totals checked against hand-computed
  orders; CSV output; audit records for suspend, reinstate and role changes.
- Admin web: Playwright tests for sign-in with TOTP, navigation per role (a moderator sees no finance), dashboard,
  one approval flow end to end, user suspension, a document opened and reviewed, zone / fee rule / category create
  forms (a refused value kept in place), a Stars wallet frozen and unfrozen, a commission rule proposed, ps right to
  left without overflow.

## 6. What is built (Phase 13)
- Everything in §3 and the screens in §2. Not yet: editing an existing category, attribute or zone area, a map for
  drawing zones (GeoJSON is pasted), and journal search; their APIs exist (`DEVELOPMENT_STATUS.md` §P13).
- **Create forms** come from the same registry: each area may name a `create` form and each row action may have
  several typed `form` fields (`src/lib/forms.ts`). Money is typed in afghanis and sent in minor units with string
  arithmetic (no floats); percentages are sent as basis points; `datetime-local` values are Kabul time (+04:30);
  translatable names have ps / fa / en inputs. The server action builds the body only from registry fields, so extra
  form keys are ignored; the API validates again. A refused field is marked and keeps what was typed. Money
  endpoints get an `Idempotency-Key` made in the browser per attempt. Row forms with several fields open in a modal
  dialog. Unit tests check that every field is a documented request property and every required property is a
  required field.
- **Documents** open through `/files/{business|driver}/{owner}/{document}`, which streams the file from the API with
  the staff token (the browser never holds it), shows PDFs and images inline with `nosniff` and a CSP that loads
  nothing else, and downloads any other type.
- Browser tests sign in as DEMO staff accounts from `DemoStaffSeeder` (public password and TOTP secret, dev/test
  only, refuses production) on a fresh `*_e2e` database (`web/apps/admin/e2e/backend.sh`).
