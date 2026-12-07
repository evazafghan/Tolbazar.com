# TolBazar — Delivery Engine (Phase 8)

> Expands `SYSTEM_ARCHITECTURE.md` §9.2. Tables: `DATABASE_SCHEMA.md` §8. Endpoints: `API_DOCUMENTATION.md` §3.5.
> Maps: **OpenStreetMap** (ADR-12, owner's choice 2026-12-07). The backend needs no map provider: distances come
> from PostGIS, positions from the devices. Map tiles are only drawn in the apps.

## 1. Three ways a vendor order reaches the customer

| | Platform delivery | Vendor delivery | Customer pickup |
|---|---|---|---|
| Courier | `drivers`: independent, applied and approved by TolBazar | `vendor_drivers`: belong to one business | none |
| Fee | platform `delivery_fee_rules` (zone or all zones, base, per km, min, max, surge) | the store's `vendor_delivery_settings` (Phase 7) | free |
| Who assigns | dispatch: offer waves to the nearest eligible drivers; first accept wins; admin queue after the last wave | the store's staff pick one of their own drivers | nobody |
| Proof | driver marks picked up at the store; **customer delivery code** (6 digits) at the door | customer delivery code | pickup code at the store (Phase 7) |
| Earnings | job snapshot: fee, platform commission, driver earning (`driver_earnings`, pending); paid out with the ledger in Phase 9 | internal to the business; the platform pays nothing | none |

Platform delivery is offered at checkout only when the store allows it (`stores.supports_platform_delivery`), both the
store and the drop-off are inside an **active delivery zone**, and a fee rule matches. Otherwise the option says why
(`NOT_OFFERED`, `ADDRESS_REQUIRED`, `OUT_OF_AREA`, `NOT_YET_AVAILABLE` when no rule exists).

## 2. Data (module `Delivery`; zones in `Geography`)

- **`delivery_zones`** (Geography): name (ps/fa/en), province, `area geography(MultiPolygon)`, active. Contract
  `Geography\Contracts\DeliveryZones::zoneAt(lat, lng)`.
- **`drivers`**: one per user; `status` pending → approved | rejected; approved ↔ suspended. `availability`
  offline | online. `vehicle_type`, `max_concurrent_jobs`, `last_location geography(Point)` + `last_location_at`
  (GiST index; this is the live position). Documents in `driver_documents` (private storage, like business documents).
- **`vendor_drivers`**: business + user, active | inactive, vehicle type, own last position. `U(id, business_id)` is the
  target of the composite FK that makes cross-business assignment impossible (validated in Phase 1).
- **`delivery_fee_rules`**: zone (or all), base, per km, min, max, surge (basis points), platform commission (basis
  points), valid from/to, priority. A zone rule beats an all-zones rule, then the highest priority, then the newest.
  The fee is quoted before a courier is known, so there is no per-vehicle rule in v1.
- **`delivery_jobs`**: one live job per vendor order (partial unique index). Mode platform | vendor, business (vendor
  mode), pickup and drop-off points, zone, status, wave, the money snapshot (fee, commission, driver earning, cash to
  collect) and the delivery-code hash and attempts.
- **`delivery_offers`** (platform): job, driver, wave, expiry, response. One offer per driver per job.
- **`delivery_assignments`**: exactly one of driver / vendor driver; one active per job; the trigger checks the job's mode
  and business.
- **`delivery_tracking_events`** (append-only): created, offered, assigned, arrived_pickup, picked_up, arrived_dropoff,
  delivered, failed, cancelled, reassigned, escalated.
- **`delivery_proofs`**: otp (photo later).
- **`delivery_fee_breakdowns`**: explains the customer fee (base, km, distance amount, surge, total, rule).
- **`driver_locations`**: position history, monthly partitions, 90-day retention (`delivery:ensure-partitions`, `delivery:prune-locations`).
- **`driver_earnings`**: one per delivered platform job, `pending` (no journal entry until Phase 9).

## 3. Lifecycle

```
vendor order:  accepted → preparing → ready ──(driver picked up)──→ out_for_delivery ──(code)──→ delivered → completed
delivery job:             created at ready → offering → assigned → picked_up → delivered
                                               ↑   └─(nobody, last wave)→ escalated (admin assigns)
                                               └── driver releases before pickup / admin reassigns
                                         failed (after pickup: goods go back to the store; vendor order back to ready)
                                         cancelled (vendor cancels the order before pickup)
```

- **Job creation.** Orders records `orders.vendor_order_status_changed`. The Delivery consumer (idempotent) creates the
  job when a delivery order becomes `ready` (within a minute: the outbox is dispatched every minute), and cancels the
  live job when an order is cancelled. The money snapshot is taken then: the fee the customer paid, split with the
  commission basis points of the current rule for the pickup zone (`delivery_fee_breakdowns` explains it).
- **Failed delivery.** After pickup the courier reports a reason; the job ends `failed` and the vendor order goes back
  to `ready` with the goods. Nothing is re-dispatched automatically: the store cancels the order, re-dispatches
  (`…/delivery/redispatch`, platform) or assigns another of its drivers (vendor).
- **Release.** Before pickup a courier can hand a job back: a platform job is offered again from wave 1 (drivers who
  already had it are skipped), a vendor job waits for the store to assign someone.
- **Orders updates.** Delivery calls `Orders\Contracts\VendorOrderFulfilment` inside its own transaction:
  `outForDelivery()` at pickup, `delivered()` with the code, `backToReady()` after a failed delivery. Orders keeps its
  state machine and history; Delivery never writes Orders tables.
- **Delivery code.** Derived from the app key and the vendor order (HMAC), like the pickup code: never stored in plain
  text, shown to the customer (tracking endpoint) while the order is on its way, checked with a keyed hash. 5 wrong
  codes lock it (the driver calls support / admin).

## 4. Platform dispatch (v1)

1. When a job opens, and on every run of `delivery:dispatch` (every 10 s), each `offering` job whose current wave expired
   starts the next wave.
2. Candidates: approved, **online**, position reported within `delivery.location_fresh_seconds`, within the wave radius of
   the pickup (PostGIS `ST_DWithin`), fewer active jobs than `max_concurrent_jobs`, not already offered this job.
   Order: distance, then rating, then the longest idle.
3. Wave *n* offers the job to `delivery.wave_size` drivers for `delivery.offer_ttl_seconds`. Radius grows from
   `delivery.radius_start_km` by `delivery.radius_step_km` per wave up to `delivery.radius_max_km`.
4. **First accept wins**: one conditional update (`… WHERE status = 'offering'`) inside a transaction that also locks the
   offer row. Other pending offers expire; a late accept gets `409 OFFER_TAKEN`.
5. After `delivery.max_waves` with nobody accepting, the job is **escalated** to the admin dispatch queue, where an
   operator assigns an approved driver.
6. Batching: a driver may hold several jobs up to `max_concurrent_jobs`; no route optimisation in v1.

These numbers are operational tuning, not business rules, so they live in `config/tolbazar.php` (`DELIVERY_*` env).
Fees and commission are never in config: they come from `delivery_fee_rules`.

**Redaction.** Until a driver accepts, an offer shows the store name and area, the drop-off **province and distance**,
the earning and the cash to collect. The recipient, phone, landmark and exact point are shown only to the assigned
courier, and only until the job ends.

## 5. Vendor delivery

- Owners and managers add drivers by mobile number (the account is created unverified if new) and deactivate them
  (`delivery.drivers.manage`). Staff with `orders.fulfil` see the business's delivery jobs and assign or reassign one of
  the business's **active** drivers. A driver of another business is `404` (tenancy) and impossible in the database.
- Vendor drivers sign in to the same **Driver app** (`app: driver`). The app shows only their business's assignments;
  platform endpoints (status, offers, earnings) refuse them with `403 PLATFORM_DRIVER_ONLY`.

## 6. Driver app API (token ability `driver:*`)

Sign-in to the driver app is allowed for approved (and suspended, read-only) platform drivers and active vendor drivers
(`Delivery\Services\DriverLoginGuard`, an `AppLoginGuard`). Applying is done from the customer app
(`POST /driver-application`, customer token); TolBazar reviews it (`/admin/drivers`). Endpoints: `API_DOCUMENTATION.md` §3.5.

Location: `POST /driver/locations` takes up to 50 points; the newest becomes the live position. The app reports about
every 10 s on a job and every 60 s online and idle (SYSTEM_ARCHITECTURE.md §7).

## 7. Realtime

v1 uses **polling** (driver offers every 5 s while online, customer tracking every 15 s). Laravel Reverb channels
(`driver.{uuid}`, `vendor-order.{uuid}`) are added when the application services are deployed (Phase 2 resumes); the
endpoints stay the same.

## 8. Deferred (and where)

| Item | Phase |
|---|---|
| Driver earnings in the ledger, COD remittance, payouts | 9 (Finance) |
| Rating drivers | 12 |
| Proof photos, signature | after v1 (endpoint accepts none yet) |
| Admin screens (zones, fee rules, driver review, dispatch queue) | 13; APIs exist now |
| Redis GEO pre-filter | when driver counts need it; PostGIS with a GiST index is used now |
| Vendor auto-dispatch | later (manual assignment now) |
