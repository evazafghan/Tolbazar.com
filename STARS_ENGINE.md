# TolBazar — Stars Engine (Phase 11, loyalty points)

> **Stars are loyalty points, not ratings.** Star *ratings* (1–5 feedback) are the Ratings module (Phase 12). The two
> share no code, tables, components or wording (CLAUDE.md rule 6). In UI text Stars are "Stars" / "ستوري" / "ستاره‌ها";
> ratings use "rating".

Customers earn Stars for completed purchases (and, if the owner enables it, for signing up). They exchange Stars for a
**reward**, which issues a personal **coupon** that takes money off a later order. TolBazar pays for that discount, not
the store. Every number (how many Stars per afghani, when they become usable, when they expire, what a reward costs and
is worth) comes from **admin-approved rule rows**: nothing is hardcoded and nothing is active until the owner decides the
reward economics.

Builds on ADR-09 (append-only ledger + lots), `SYSTEM_ARCHITECTURE.md` §9.4 and `DATABASE_SCHEMA.md` §10.

## 1. Who can do what

| Actor | Can |
|---|---|
| Customer | See their balance (available, pending, expiring soon), history, the reward catalogue; redeem a reward (idempotent); see their coupons; use one coupon at checkout |
| Stars admin (`stars.manage`) | Propose rules, campaigns, reward items and manual awards or deductions; freeze or unfreeze a wallet; view any wallet |
| Second Stars admin (`stars.manage`, a **different** person) | Approve or reject what the first proposed (maker-checker: requester ≠ approver, enforced in code and by a database CHECK) |
| System | Earn from events, release pending Stars, expire lots, reconcile wallets |

## 2. The ledger

- `star_transactions` is **append-only** (trigger). The only update allowed is `status` `pending → available | void`.
  Types: `earn`, `promo_bonus`, `admin_award` (positive); `redeem`, `expire`, `admin_deduction`, `refund_reversal`
  (negative). The sign is a CHECK.
- `UNIQUE(idempotency_key)` makes every earning exactly-once: `earn:<rule>:<event source>` (e.g.
  `earn:purchase:vendor_order:<uuid>`), `registration:<user>`, `redeem:<user>:<Idempotency-Key>`, `adjustment:<id>`,
  `expire:<lot>`. A duplicate event inserts nothing (scenario 16).
- **Lots**: when Stars become available a `star_lots` row records `original`, `remaining` and `expires_at`. Redemptions,
  deductions and expiry consume lots **oldest expiry first** (FIFO) and record each piece in `star_lot_consumptions`.
- `customer_star_wallets` is a **cached** projection (available, pending, totals), changed only in the same transaction
  as the ledger row, with the wallet row locked. `stars:reconcile` (nightly) checks
  wallet.available = Σ available ledger = Σ lot.remaining and wallet.pending = Σ pending ledger; mismatches are logged
  and stored for staff, never auto-fixed.

## 3. Earning

| Trigger (`star_rules.trigger`) | Source | Stars |
|---|---|---|
| `purchase_amount` | `orders.vendor_order_completed` (return window over) | floor(paid goods ÷ `config.per_amount`) × `config.stars`, if paid goods ≥ `config.min_amount`. Paid goods = store order total − delivery fee (after store discounts **and** any coupon) |
| `first_order` | the customer's first completed store order that earns | `stars_fixed` (once per customer) |
| `registration` | `identity.user_registered` | `stars_fixed` (once per customer) |

Not built yet: `repeat_purchase`, `referral`, `milestone`, `promo_event` (CHECK values reserved).

- **Active rule** = `status = active` (approved by a second admin), `valid_from ≤ db clock < valid_to`; if several of a trigger match, the highest
  `priority` wins (then the newest). The rule id is stored on the transaction.
- **Caps** (anti-fraud): `per_user_cap` Stars per `period` (`day`, `month`, `lifetime`, `once`), counted from the ledger
  under the wallet lock; an earning that would exceed the cap is cut to what is left (0 → nothing recorded).
- **Pending**: Stars are `pending` for `pending_days` (0 = available at once). `stars:release-pending` (hourly) makes them
  available and opens their lot with `expires_at = available_at + expiry_days` (null `expiry_days` = never expires).
- **Campaigns** (`star_campaigns`, approved, in their window): multiply the purchase earning (`multiplier_bps`, 10 000 = ×1)
  and/or add `bonus_stars`, for listed rules only, within `budget_stars` (spent under a row lock; once spent, the
  campaign adds nothing). The extra is a separate `promo_bonus` row so reports can tell base from promotion.
- **Frozen wallet**: earning is recorded but stays `pending` until unfrozen; redemption is refused (`STARS_WALLET_FROZEN`).
- Earning on returns: Stars are earned only at completion (after the return window), so a returned order never earned.
  `refund_reversal` exists for a refund recorded after completion; Phase 9 has no such path today.

## 4. Rewards and coupons

- `star_reward_items`: name (ps/fa/en), `type = coupon` (others reserved), `cost_stars`, `value_amount` (AFN off),
  `min_order_amount`, `valid_days` (coupon lifetime), optional `stock`. Created `pending`; a different admin approves it
  before customers see it. Deactivating is one admin, audited.
- **Redeem** (`POST /me/stars/redemptions`, `Idempotency-Key`): lock the wallet; check not frozen, item active, stock,
  available ≥ cost; consume lots FIFO; insert `redeem` (−cost); create the coupon and `star_redemptions`. A replay returns
  the same redemption (scenario 17).
- **Coupons** (`coupons`, owned by Stars for now): personal (`user_id`), platform-funded, a random code, one use,
  `expires_at`. Statuses `issued → used` (at order placement) and back to `issued` if **every** store order of that order
  is cancelled before completion; `issued → expired` (nightly). A used coupon is not returned on a return or a partial
  cancellation. Expired or unused coupons do not give Stars back.

## 5. Checkout

- `POST /checkout/quote` takes an optional `coupon` (uuid). Orders asks the contract `Stars\Contracts\StarCoupons` for the
  discount: the coupon must be the customer's, `issued`, not expired and the goods total ≥ `min_order_amount`
  Otherwise the quote carries an issue (`COUPON_NOT_FOUND`, `COUPON_EXPIRED`, `COUPON_USED`, `COUPON_MIN_ORDER`) and is
  not placeable until the customer removes the coupon; the coupon is never silently dropped.
- The discount (≤ goods total, never the delivery fee) is split over the store orders in proportion to their goods
  subtotals (largest remainder), stored as `stars_discount_amount` on `orders` and `vendor_orders`; `orders.stars_redeemed`
  records the Stars the coupon cost. The quote fingerprint includes it, so placement re-checks it.
- Placement marks the coupon `used` inside the order transaction (row lock): two orders cannot use one coupon.

## 6. Money (Finance)

The customer pays the store (or the TolBazar driver) the total **after** the coupon. TolBazar makes the store whole
when the store order completes. Commission is on the store's own prices, before the coupon.

| When | Entry |
|---|---|
| A store order with a Stars discount *S* completes | Dr `expense:promotions:stars` *S* / Cr `vendor:<id>:payable` *S* (in addition to the Phase 9 entries) |

As built: journal entry type `stars_discount`, idempotency key `stars_discount:<vendor order uuid>`, posted by
`Postings::settlement` from the `stars_discount` field of `orders.vendor_order_completed`; the commission record's base is
the goods price before the coupon. A cancelled store order never completes, so nothing is posted. Stars themselves are not money and have no ledger entry
until a coupon is used.

## 7. Admin and audit

Rules, campaigns, reward items and manual adjustments are created `pending` by one admin and approved or rejected by a
different one (`approved_by <> requested_by` CHECK). Retiring a rule or reward, freezing a wallet: one admin, audited. All
writes are in `audit_logs`. Admin screens come with Phase 13; the APIs exist now.

## 8. Defaults (`config/tolbazar.php` → `stars`)

Only operational settings live in config: expiring-soon window for the balance (30 days), page size. No earning or
reward numbers.

## 9. Deferred

| Item | When |
|---|---|
| Referral, milestone, repeat-purchase and promo-event rules | owner's reward economics |
| Shared / vendor-funded / percent coupons | promotions work after the pilot |
| Stars on auctions | not planned (auction money never passes TolBazar) |
| Notifications ("you earned", "expiring soon") | Notifications module |
| Admin screens | Phase 13 |
