# TolBazar — Entity Relationship Diagrams

> Phase 1 design. Column-level detail: `DATABASE_SCHEMA.md`. Runnable integrity-critical DDL: `docs/schema/reference_core.sql`.
> Diagrams are split by domain for readability (GitHub renders Mermaid).

## 1. Identity, Geography, Vendor

```mermaid
erDiagram
  users ||--|| user_profiles : has
  users ||--o{ user_addresses : has
  users ||--o{ user_verifications : submits
  users ||--o{ device_sessions : signs_in
  users ||--o{ business_members : member_of
  provinces ||--o{ districts : contains
  districts ||--o{ neighborhoods : contains
  user_addresses }o--|| districts : located_in
  businesses ||--o{ business_members : has
  businesses ||--o{ business_documents : has
  businesses ||--o{ stores : operates
  stores ||--o{ store_staff : employs
  stores ||--o{ store_hours : opens
  stores ||--|| vendor_delivery_settings : configures
  businesses ||--o{ delivery_zones : defines
  businesses ||--o{ vendor_drivers : employs
  users ||--o| drivers : "is platform driver"
  users ||--o{ vendor_drivers : "is vendor driver"
```

## 2. Catalog, Inventory, Cart

```mermaid
erDiagram
  categories ||--o{ categories : parent_of
  categories ||--o{ products : classifies
  categories ||--o{ product_attributes : defines
  businesses ||--o{ products : owns
  products ||--o{ product_variants : has
  products ||--o{ product_images : has
  products ||--o{ product_approvals : reviewed_by
  stores ||--o{ store_products : sells
  product_variants ||--o{ store_products : offered_as
  store_products ||--|| inventories : stock
  store_products ||--o{ inventory_movements : moves
  store_products ||--o{ stock_reservations : reserved
  carts ||--o{ cart_items : contains
  cart_items }o--|| store_products : refers
  carts ||--o{ checkout_sessions : checks_out
```

## 3. Orders, Delivery (mixed fulfillment)

```mermaid
erDiagram
  users ||--o{ orders : places
  orders ||--|{ vendor_orders : "split per vendor"
  orders ||--|| order_addresses : "address snapshot"
  vendor_orders }o--|| stores : fulfilled_by
  vendor_orders ||--|{ order_items : contains
  vendor_orders ||--o{ order_status_history : logs
  vendor_orders ||--o| order_cancellations : may_have
  vendor_orders ||--o| delivery_jobs : "if platform/vendor delivery"
  delivery_jobs ||--o{ delivery_offers : "platform only"
  delivery_offers }o--|| drivers : offered_to
  delivery_jobs ||--o{ delivery_assignments : assigned
  delivery_assignments }o--o| drivers : "platform courier"
  delivery_assignments }o--o| vendor_drivers : "vendor courier (same business only)"
  delivery_jobs ||--o{ delivery_tracking_events : tracks
  delivery_jobs ||--o{ delivery_proofs : proves
  delivery_jobs ||--|| delivery_fee_breakdowns : explains
  delivery_jobs ||--o| driver_earnings : "platform only"
  drivers ||--o{ driver_payouts : requests
  drivers ||--o{ driver_documents : submits
  drivers ||--o{ driver_vehicles : owns
```

## 4. Auctions (C2C)

```mermaid
erDiagram
  users ||--o{ auctions : sells
  auctions ||--o{ auction_images : has
  auctions ||--o{ auction_bids : receives
  users ||--o{ auction_bids : places
  users ||--o{ auction_watchlists : watches
  auctions ||--o| auction_transactions : "won → transaction"
  auction_transactions ||--o{ payments : paid_by
  auction_transactions ||--o| delivery_jobs : delivered_by
  auction_transactions ||--o{ auction_disputes : disputed
```

## 5. Stars (loyalty) — separate from Ratings

```mermaid
erDiagram
  users ||--|| customer_star_wallets : owns
  users ||--o{ star_transactions : ledger
  star_rules ||--o{ star_transactions : triggers
  star_campaigns ||--o{ star_transactions : boosts
  star_transactions ||--o| star_lots : "earn creates lot"
  star_lots ||--o{ star_lot_consumptions : consumed
  star_transactions ||--o{ star_lot_consumptions : consumes
  star_reward_items ||--o{ star_redemptions : redeemed_as
  star_redemptions ||--|| star_transactions : debits
  star_redemptions ||--o| coupons : issues
  star_adjustments ||--o| star_transactions : approved_into
```

## 6. Ratings (feedback)

```mermaid
erDiagram
  users ||--o{ ratings : writes
  ratings ||--|{ rating_scores : "per category"
  rating_categories ||--o{ rating_scores : defines
  ratings ||--o| rating_responses : answered
  ratings ||--o{ rating_reports : reported
  ratings ||--o{ rating_moderation_logs : moderated
  vendor_orders ||--o{ ratings : "context: store rating"
  delivery_assignments ||--o{ ratings : "context: driver rating"
```

## 7. Finance (double entry)

```mermaid
erDiagram
  ledger_accounts ||--o{ journal_lines : posts
  journal_entries ||--|{ journal_lines : "balanced lines"
  journal_entries ||--o| journal_entries : reverses
  payments ||--o{ payment_transactions : logs
  orders ||--o{ payments : paid_by
  commission_rules ||--o{ commission_transactions : applied
  commission_transactions }o--|| journal_entries : posted_as
  vendor_payouts }o--|| journal_entries : posted_as
  driver_payouts }o--|| journal_entries : posted_as
  refunds }o--o| journal_entries : posted_as
  cod_remittances }o--|| journal_entries : posted_as
```

## 8. Specialized verticals

```mermaid
erDiagram
  products ||--o| properties : "listable"
  listings ||--o| properties : "listable"
  auctions ||--o| properties : "listable"
  products ||--o| vehicles : "listable"
  listings ||--o| vehicles : "listable"
  auctions ||--o| vehicles : "listable"
  products ||--o| handicraft_details : "listable"
  listings ||--o| handicraft_details : "listable"
```

## 9. Key invariants enforced by the database

| Invariant | Mechanism |
|---|---|
| Journal entry balances | Deferred constraint trigger on `journal_lines` |
| Ledger is immutable | `BEFORE UPDATE OR DELETE` trigger raises |
| Inventory never negative / over-reserved | `CHECK (on_hand >= 0 AND reserved >= 0 AND reserved <= on_hand)` |
| No cross-vendor courier assignment | Composite FK `(vendor_driver_id, business_id)` + job/business match trigger |
| Exactly one courier type per assignment | `CHECK (num_nonnulls(driver_id, vendor_driver_id) = 1)` |
| One active assignment per job | Partial unique index `WHERE status='active'` |
| No self-bidding | Trigger on `auction_bids` |
| Bids immutable | Trigger |
| No duplicate bid submissions | `UNIQUE (bidder_id, idempotency_key)` |
| No duplicate Stars award | `UNIQUE (idempotency_key)` on `star_transactions` |
| Stars wallet never negative | `CHECK (available >= 0)` |
| One rating per transaction/subject | Composite unique on `ratings` |
| Rating score 1–5 | `CHECK` |
| One auction transaction per auction | `UNIQUE (auction_id)` |
