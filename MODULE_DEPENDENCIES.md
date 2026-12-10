# TolBazar — Module Dependency Map

> Phase 1 design. Arrows point from a module **to what it depends on**. Enforced from Phase 3 by Pest architecture tests: a module may use another only via its `Contracts/` or by listening to its events.

```mermaid
flowchart BT
  Identity
  Geography
  Audit --> Identity
  Notifications --> Identity
  Vendor --> Identity & Geography
  Catalog --> Vendor
  Inventory --> Catalog
  Search -. projections .-> Catalog
  Cart --> Inventory & Identity
  Orders --> Cart & Inventory & Catalog & Identity
  Delivery --> Orders & Geography & Vendor
  Payments --> Orders
  Finance --> Orders & Delivery & Payments
  Auctions --> Identity & Notifications & Payments & Delivery
  Listings --> Catalog & Identity
  Stars --> Identity
  Ratings --> Orders & Delivery & Auctions
  Support --> Identity
  Admin --> Identity & Vendor & Catalog & Orders & Delivery & Finance & Auctions & Stars & Ratings & Listings & Support
```

> **As built (Phase 5):** Catalog uses `Vendor\Contracts\VendorTenancy`; Inventory uses `VendorTenancy` and `Catalog\Contracts\ProductCatalog` and exposes `StockLedger` and `OfferPricing`; Search owns the read-only view `search_offers` (its projection), listens to `catalog.*`, `inventory.*` and `vendor.store_updated` / `vendor.business_*` outbox events, and reads through the Catalog, Inventory and Vendor contracts.

> **As built (Phase 6):** Search exposes `Search\Contracts\OfferListings` (visibility, live price, availability and the presented listing for offers). Cart depends only on `OfferListings` and `Vendor\Contracts\VendorTenancy` (store names and minimum orders); it never reads Inventory tables. Wishlists live in the Cart module.

> **As built (Phase 7):** Orders depends on `Cart\Contracts\CartLines` (read and remove ordered lines), `Search\Contracts\OfferListings` (live price, discount and name snapshots), `Inventory\Contracts\StockLedger` (reserve, commit, release, restock), `Identity\Contracts\AddressBook` (address snapshot), `Vendor\Contracts\FulfillmentQuotes` (per-store methods, fees by distance, pickup info) and `VendorTenancy`/`VendorAccess` (vendor routes). It reads no other module's tables and publishes `orders.order_placed`, `orders.vendor_order_placed`, `orders.vendor_order_status_changed` and `orders.vendor_order_completed` through the outbox. Shared adds the `idempotent` middleware.

> **As built (Phase 8):** Delivery depends on `Orders\Contracts\VendorOrderFulfilment` (read delivery orders; move them `ready → out_for_delivery → delivered`, or back to `ready`), `Vendor\Contracts\FulfillmentQuotes` (which it **decorates** to price platform delivery), `VendorTenancy` (vendor routes, store names), `Geography\Contracts\DeliveryZones` / `GeoDirectory`, `Identity\Contracts\UserDirectory` and `AppLoginGuard` (Driver app sign-in). It consumes `orders.vendor_order_status_changed` (open a job at `ready`, end it at `cancelled`) and publishes `delivery.job_created`, `delivery.job_escalated` and `delivery.job_delivered`. Orders does not depend on Delivery.

> **As built (Phase 9, cash only):** Finance depends on `Catalog\Contracts\ProductCatalog` (product categories and the category path for commission rules), `Delivery\Contracts\PlatformCouriers` (driver ids and names, cash on the day's delivered jobs) and `VendorTenancy` (vendor routes, business names and ids). It consumes `delivery.job_delivered`, `orders.vendor_order_completed`, `orders.refund_approved` and `orders.refund_paid` and posts journal entries; it never writes other modules' tables. Orders depends on `Finance\Contracts\CommissionRates` (the per-item snapshot at placement) and keeps refund decisions in its own `refunds` table; Delivery depends on `Finance\Contracts\CourierBalances` for the driver's balance. There is no Payments module yet.

> **As built (Phase 10, cash only):** Auctions depends on `Identity\Contracts\UserDirectory` (bidder status and phone, contact details for the two parties), `Identity\Contracts\AccountSignals` (device sessions and account age for shill-bidding flags), `Catalog\Contracts\ProductCatalog` (categories), `Geography\Contracts\GeoDirectory` (provinces) and `Finance\Contracts\CommissionRates::forAuction` (snapshot at closure) and `SellerBalances` (commission owed blocks new listings). It emits `auctions.live`, `auctions.cancelled`, `auctions.bid_placed`, `auctions.outbid`, `auctions.closed`, `auctions.transaction_completed`, `auctions.transaction_failed` and `auctions.transaction_refunded`; Finance consumes `auctions.transaction_completed` and posts the commission. No Payments or Delivery dependency yet (cash at handover, seller delivery or pickup).

> **As built (Phase 11):** Stars depends only on `Identity\Contracts\UserDirectory`. It consumes `orders.vendor_order_completed` (purchase and first-order Stars; the payload carries `customer_completed_orders` and `stars_discount`) and `identity.user_registered` (registration Stars) and never reads Orders tables. It exposes `Stars\Contracts\StarCoupons` (`quote`, `use`, `release`), which Orders calls at checkout, at placement and when every store order of an order is cancelled. Finance posts the coupon discount from `orders.vendor_order_completed`; it does not depend on Stars. Stars has no dependency on Ratings, and Ratings will have none on Stars.

> **As built (Phase 12, ratings):** Ratings depends on `Orders\Contracts\RatableOrders` (the customer's store orders), `Delivery\Contracts\DriverRatings` (who delivered; driver aggregates), `Vendor\Contracts\StoreRatings` (business members; store aggregates), `Vendor\Contracts\VendorTenancy` and `Identity\Contracts\UserDirectory` / `AccountSignals`. Eligibility is read at rating time through these contracts; Ratings never reads or writes another module's tables. It emits `ratings.rating_published`. No Auctions dependency yet (auction-seller ratings are reserved). A test checks that Ratings and Stars never reference each other.

## Dependency table

| Module | Depends on (hard) | Listens to events from (soft) | Publishes events consumed by |
|---|---|---|---|
| Identity | none | none | all (`UserRegistered`, `UserSuspended`) |
| Geography | none | none | none |
| Audit | Identity | all privileged actions | none |
| Notifications | Identity | Orders, Delivery, Auctions, Stars, Ratings, Support | none |
| Vendor | Identity, Geography | none | Catalog, Admin (`BusinessApproved`) |
| Catalog | Vendor | none | Search, Inventory (`ProductApproved`) |
| Inventory | Catalog | Orders (reserve/commit/release) | Search (`StockChanged`) |
| Search | none (read projections) | Catalog, Inventory, Auctions | none |
| Cart | Search (`OfferListings`), Vendor (`VendorTenancy`) | none | none |
| Orders | Identity, Catalog, Inventory, Cart | Payments, Delivery | Delivery, Finance, Stars, Ratings, Notifications |
| Delivery | Orders, Geography, Vendor, Identity | Orders (`orders.vendor_order_status_changed`) | Finance, Ratings, Notifications |
| Payments | Orders (via contract `Payable`) | none | Orders, Auctions, Finance |
| Finance | Orders, Delivery, Payments | Orders, Delivery, Payments, Auctions, Refunds | none |
| Auctions | Identity, Notifications, Payments, Delivery | Payments | Finance, Ratings, Notifications |
| Stars | Identity | Orders (`VendorOrderCompleted`, `RefundCompleted`), Identity (`UserRegistered`) | Notifications |
| Ratings | Orders, Delivery, Auctions (eligibility contracts) | Orders, Delivery, Auctions | Notifications |
| Verticals | none (database foreign keys to `provinces`) | none | none (Catalog, Auctions, Search use its `VerticalDetails` contract) |
| Listings | Catalog, Identity | none | Search |
| Support | Identity | none | Notifications |
| Admin | contracts only: Orders (`SalesAnalytics`), Finance (`FinanceSummary`), Identity (`UserDirectory`), Shared (`WorkQueues`, filled by each module) | none | none |

**Note on Stars:** per spec, Stars depends only on Identity plus *eligible business events*. It never queries Orders tables directly; it learns about purchases through the `VendorOrderCompleted` outbox event payload (amount, customer, order uuid). This keeps the loyalty engine independent.

## Build order derived from the graph

1. Identity → Geography → Audit → Notifications (skeleton)
2. Vendor
3. Catalog → Inventory → Search
4. Cart → Orders
5. Delivery
6. Payments → Finance
7. Auctions
8. Stars
9. Ratings, Listings
10. Admin (incrementally alongside each module), Support

This matches the 16-phase roadmap in `DEVELOPMENT_ROADMAP.md`.

## Forbidden dependencies (tested)

- `Stars` ↛ `Ratings` and `Ratings` ↛ `Stars` (rule 8)
- Platform drivers (`drivers`) and vendor drivers (`vendor_drivers`) are never merged (rule 7): the Driver app resolves a `Delivery\Services\Courier` that holds the caller's platform-driver row and vendor-driver rows side by side; the database trigger keeps each job's courier of the right kind and business
- No module ↛ another module's `Models\*` (only `Contracts\*`)
- No module ↛ `Admin`
