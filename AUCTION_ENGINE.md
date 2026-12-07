# TolBazar — Auction Engine (Phase 10, C2C)

> Expands `SYSTEM_ARCHITECTURE.md` §9.3 (lifecycle, bid placement, closure) and ADR-08 (row lock per auction).
> Tables: `DATABASE_SCHEMA.md` §9. Endpoints: `API_DOCUMENTATION.md` §3.7. Reference algorithm validated in Phase 1
> (`docs/schema/reference_core.sql`: `place_bid`, `close_due_auctions`).
> **Cash only** (owner, 2026-12-07): the buyer pays the seller in cash at handover. TolBazar never holds the money.

## 1. Who can do what

| Actor | Can |
|---|---|
| Any signed-in customer with a verified phone | Bid, watch auctions, see their bids |
| A **seller** (customer with an active seller profile) | Create auctions (draft → submit), cancel a live auction **only while it has no bids** |
| Moderators (`auctions.moderate`: admin_super, admin_ops, admin_moderator) | Approve or reject submitted auctions, cancel any auction with a reason, suspend sellers, resolve disputes, see flagged bids |
| Public | Browse live and scheduled auctions, see bid history with **bidders masked** ("Bidder 1", "Bidder 2" per auction) |

A seller profile (display name, province, short bio) is created by the customer and is active at once when the phone is
verified. A suspended seller cannot create or submit auctions; their live auctions keep running unless a moderator
cancels them. A seller with unpaid commission above `auctions.max_commission_owed` cannot submit new auctions.

## 2. Lifecycle

```
draft ──submit──► pending_review ──approve──► scheduled ──starts_at──► live ──ends_at──► won | unsold
                        │                                   │
                        └─reject─► rejected                 └─cancel (no bids) ─► cancelled
```

- Drafts are editable; once submitted, nothing changes except by moderation (reject sends it back to `rejected`; the seller
  copies it into a new draft).
- On approval: `starts_at` in the past → `live` immediately; otherwise `scheduled`. `auctions:start-due` (every minute)
  makes scheduled auctions live.
- Duration: `auctions.min_duration_hours` (default 1) to `auctions.max_duration_days` (default 14), checked at submit
  (`AUCTION_DURATION_INVALID`). If the planned start passed while the auction waited for review, approval starts it now and
  keeps the planned duration.
- `auctions:close-due` (every minute) closes live auctions whose `ends_at` ≤ the **database clock**, `FOR UPDATE SKIP
  LOCKED`, idempotent (status guard): highest bid ≥ reserve (or starting price) → `won` and an auction transaction;
  otherwise `unsold`.

## 3. Bidding

One transaction (ADR-08):
1. Lock the auction row (`FOR UPDATE`).
2. Check: `live`, DB clock in [`starts_at`, `ends_at`); bidder ≠ seller (also a DB trigger); bidder's phone verified and
   account active; amount ≥ starting price (first bid) or current price + minimum increment; the bidder is not already the
   highest bidder (`ALREADY_HIGHEST_BIDDER`); amount ≤ `auctions.max_bid_multiple` × current price (typo guard, default 10).
3. Insert the bid (append-only), update price, leader and count.
4. **Anti-sniping:** a bid in the last `snipe_window_seconds` extends `ends_at` by `snipe_extension_seconds`, at most
   `max_extensions` times. Values are copied from `config('tolbazar.auctions')` when the auction is created.
5. Outbox `auctions.bid_placed` (and `auctions.outbid` for the previous leader).

`Idempotency-Key` is required; a replay with the same key returns the original bid (unique `(bidder_id, idempotency_key)`).
No proxy (automatic) bidding in v1.

**Shill-bidding signals:** every bid stores the IP and device session. A bid is **flagged** (not refused) when the bidder
shares an IP or device with the seller's recent sessions or the bidder account is younger than
`auctions.new_account_flag_hours`. Moderators review flags; refusing on heuristics would block families sharing a phone.

## 4. After the auction: cash at handover

`auction_transactions` (one per won auction): buyer, seller, winning bid, hammer price, commission snapshot,
fulfillment method, status.

| Status | Meaning | Next |
|---|---|---|
| `awaiting_fulfillment` | Won. Buyer and seller now see each other's name and phone to arrange handover. Payment due by `payment_due_at` (`auctions.payment_due_days`, default 3) | Buyer confirms receipt → `completed`; seller reports a no-show after the due date → `payment_failed`; buyer opens a dispute → `disputed` |
| `completed` | Buyer confirmed (or the seller marked it handed over and `auctions.auto_complete_days`, default 7, passed without a dispute) | final |
| `payment_failed` | Buyer did not pay or collect | final (second-chance offers later) |
| `disputed` | Moderator decides: `resolved_seller` → `completed`, `resolved_buyer` → `refunded` (the seller returns the cash outside TolBazar; recorded) | final |

`awaiting_payment` from the schema is not used while payments are cash at handover.

**Fulfillment methods (v1):** `pickup` (buyer meets seller) and `seller_delivery`, as the seller allows when creating the
auction. TolBazar-driver delivery for auctions is **deferred**: Delivery jobs belong to a store today, and C2C sellers have
none.

## 5. Commission

- `commission_rules` gains stream `auction` (scopes `global` and `category`; `business` does not apply to individuals). Same
  two-admin approval. No rule → 0 bps and listed as a gap.
- Snapshot at closure on the transaction (`commission_bps_snapshot`, rule id). Charged only when the transaction
  **completes** (`auctions.transaction_completed` → Finance): Dr `customer:<seller>:commission_receivable` / Cr
  `revenue:commission:auction`.
- The seller pays the commission in cash at a TolBazar office: `POST /admin/finance/seller-commission-payments`
  (Dr `platform:cash` / Cr the receivable).
- Disputes resolved for the buyer and no-shows never charge commission.

## 6. Data and privacy

- Bids, auctions and transactions are kept for the life of the platform; bidders are shown masked to everyone but
  themselves and moderators.
- Phone numbers of buyer and seller are shown only to each other, only after the auction is won.
- Photos use the shared image pipeline (EXIF/GPS stripped, WebP/AVIF), up to `auctions.max_images`.

## 7. Deferred

| Item | When |
|---|---|
| TolBazar-driver delivery for auctions | with store-less pickups in Delivery |
| Online payment, escrow, deposits | first contracted provider |
| Proxy bidding, second-chance offers, buy-now | later |
| Realtime bid updates (websockets) | with Reverb; clients poll now |
| Auctions in Meilisearch | when volume needs it; browse uses PostgreSQL now |
| Screens for moderators | Phase 13 (APIs now) |
