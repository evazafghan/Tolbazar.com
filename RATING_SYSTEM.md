# TolBazar — Rating System and Verticals (Phase 12)

> **Ratings are feedback (1–5), not Stars.** Stars are loyalty points (`STARS_ENGINE.md`). The two share no code,
> tables, components or wording (CLAUDE.md rule 6). In UI text ratings are "rating" / "درجه بندي" / "امتیاز"; never
> "Stars" / "ستوري" / "ستاره‌ها". A rating is shown with its number (e.g. "4.6 ★ · 23 ratings"), never only an icon.

Builds on ADR-10, `SYSTEM_ARCHITECTURE.md` §9.6, `DATABASE_SCHEMA.md` §11 and §13, `API_DOCUMENTATION.md` §3.9.
Part A (ratings) is built first; Part B (verticals) follows in the same phase.

---

# Part A. Ratings

## A1. Who can rate what

| Subject | Who | When (eligibility) | Context |
|---|---|---|---|
| **Store** (`store`) | The customer of the order | The store order is `completed` (after the return window), within `ratings.window_days` of completion | `vendor_order` |
| **TolBazar driver** (`driver`) | The customer of the order | The delivery job is `delivered` (mode `platform`), within `ratings.window_days` of delivery | `delivery_job` |
| **Store's own driver** (`vendor_driver`) | The customer of the order | The delivery job is `delivered` (mode `vendor`), within the window | `delivery_job` |

- One rating per **(rater, subject, context)**: a database UNIQUE constraint. Rating the store and the driver of the
  same order are two separate ratings (scenario 19), each with its own categories.
- A store is rated on store orders, never on a product. Product reviews and auction-seller ratings use the same tables
  later (`subject_type` `product`, context `auction_transaction` are reserved, not built).
- Picked-up orders have no driver. Failed or cancelled jobs cannot be rated.
- Eligibility is checked **at the moment of rating** through read-only contracts (`Orders\Contracts\RatableOrders`,
  `Delivery\Contracts\RatableDeliveries`). Ratings never reads another module's tables. The opportunities list
  (`GET /me/rating-opportunities`) uses the same contracts.
- Vendors and drivers have **no write path** to ratings. A store may reply once publicly and anyone may report abuse.

## A2. A rating

| Field | Rule |
|---|---|
| `overall` | 1–5, required |
| `scores` | optional sub-scores 1–5 for the subject's categories (`rating_categories`) |
| `comment` | optional, ≤ 1000 characters, plain text; phone numbers and links are refused (`RATING_COMMENT_CONTACT`) so ratings cannot be used to advertise or leak contacts |
| `status` | `published`, `pending_moderation`, `hidden`, `removed` |
| `editable_until` | created + `ratings.edit_hours`; the rater may change scores and comment until then (`RATING_NOT_EDITABLE` after) |

Categories (seeded, translated ps/fa/en):
- store: `quality`, `communication`, `packaging`, `preparation`
- driver and vendor driver: `speed`, `behavior`, `handling`, `communication`

## A3. Moderation and fraud signals

- New ratings are `published` at once, unless a signal holds them as `pending_moderation` (not public, counted nowhere):
  - the rater's account is younger than `ratings.new_account_days`, **and** the rating has a comment;
  - the rater has made more than `ratings.daily_limit` ratings in the last 24 h (velocity);
  - the rating is praise (overall ≥ 4) from an account linked to the store's business
    (`Identity\Contracts\AccountSignals::linkReasons` with a business member: shared sign-in IP). Shared IPs are common
    behind Afghan mobile carriers, so criticism from linked accounts is not held. A business member rating their own
    store is refused outright (`RATING_OWN_STORE`), also for the store's own drivers.
  The reasons are stored in `fraud_reasons` for moderators; they are never shown to the rater.
- **Reports**: any signed-in user, once per rating (`reason`: `spam`, `abusive`, `personal_info`, `fake`, `other`).
  When open reports reach `ratings.auto_hide_reports` a published rating moves to `pending_moderation`.
- **Moderators** (`ratings.moderate`): `publish`, `hide`, `remove` (final), `restore` (hidden → published), each with a
  reason, written to the append-only `rating_moderation_logs` and to `audit_logs`. Resolving reports marks them
  `resolved` or `dismissed`.
- Replies follow the same rules: contact details are refused; a moderator can hide a reply.

## A4. Aggregates

- Only `published` ratings count. After each change that affects a subject (create, edit, moderation) a job
  recomputes that subject **after commit** (idempotent, from the ratings table, never incremental):
  - `rating_avg` = mean of `overall` (2 decimals), `rating_count` = number of published ratings;
  - `rating_score` = Bayesian mean `(C·m + Σ overall) / (C + n)` with `C = ratings.prior_weight` and `m` = the mean of
    all published ratings of that subject type (3.5 while there are none). Used for **ordering** (dispatch, store
    lists), so one 5-star rating never beats a long good record. The public shows `rating_avg` and `rating_count`.
- Written through owner contracts: `Vendor\Contracts\StoreRatingAggregates`, `Delivery\Contracts\DriverRatingAggregates`
  (stores, `drivers`, `vendor_drivers` keep their columns; Ratings never updates them directly).
- `ratings:recompute` (nightly) recomputes every subject with ratings, so a lost job heals.

## A5. Privacy

- The public sees the rater as first name + initial (or "Customer"), never phone, uuid or order number.
- Stores see the same on their ratings, plus the store order number (they already know it).
- Drivers see only their summary (average, count, category averages), never individual comments with names.

## A6. Settings (`config/tolbazar.php` → `ratings`)

| Key | Default | Meaning |
|---|---|---|
| `window_days` | 30 | days after completion / delivery to rate |
| `edit_hours` | 48 | hours to edit a rating |
| `daily_limit` | 10 | more ratings in 24 h → held for moderation |
| `new_account_days` | 3 | younger accounts with a comment → held |
| `auto_hide_reports` | 3 | open reports that hold a published rating |
| `prior_weight` | 5 | Bayesian prior weight `C` |

These are product settings, not money; the owner can change them per environment.

## A7. Database (as designed in `DATABASE_SCHEMA.md` §11, refined)

- `rating_categories` (`subject_type`, `code`, `name` JSONB, `sort`, `is_active`), U(`subject_type`, `code`).
- `ratings`: `uuid`, `rater_id`, `subject_type` C(`store`, `driver`, `vendor_driver`, `product`), `subject_id`,
  `context_type` C(`vendor_order`, `delivery_job`, `auction_transaction`), `context_id`, `context_uuid`,
  `business_id` (store and vendor-driver ratings: for tenancy), `overall` C 1..5, `comment`, `status`, `fraud_reasons`
  JSONB, `editable_until`, `edited_at`, timestamps.
  **U(`rater_id`, `subject_type`, `subject_id`, `context_type`, `context_id`)**; index (`subject_type`, `subject_id`,
  `status`, `created_at`). No soft delete: removal is a status.
- `rating_scores` PK(`rating_id`, `category_id`), score C 1..5; a trigger checks the category's subject type.
- `rating_responses`: `rating_id` U, `responder_id`, `body`, `status` C(`published`, `hidden`).
- `rating_reports`: U(`rating_id`, `reporter_id`), `reason`, `note`, `status` C(`open`, `resolved`, `dismissed`).
- `rating_moderation_logs`: append-only (trigger), `rating_id`, `moderator_id`, `action`, `from_status`, `to_status`,
  `reason`.
- `stores`, `drivers`, `vendor_drivers` gain `rating_score numeric(3,2)` (owner-module migrations).

## A8. API (`/api/v1`)

| Method | Path | Who | Notes |
|---|---|---|---|
| GET | `/me/rating-opportunities` | customer | Stores and drivers they can still rate (with the window end) |
| GET | `/me/ratings` | customer | Their ratings, newest first |
| POST | `/ratings` | customer | `vendor_order` (uuid), `subject` (`store` or `driver`: whoever delivered that store order), `overall`, `scores{}`, `comment`. `Idempotency-Key` not needed: the unique key makes a repeat return `409 RATING_EXISTS` with the existing uuid |
| PATCH | `/ratings/{uuid}` | the rater | within the edit window |
| POST | `/ratings/{uuid}/report` | signed in | once per user |
| GET | `/stores/{slug}/ratings` | public | summary (avg, count, distribution 1–5, category averages) + cursor page of published ratings with replies |
| GET | `/vendor/businesses/{b}/ratings` | vendor (`ratings.view`) | the business's store ratings (published and held), filter by store; other business → 404 |
| POST | `/vendor/businesses/{b}/ratings/{uuid}/response` | vendor (`ratings.respond`) | one public reply; other business → 404 |
| GET | `/driver/ratings` | TolBazar driver | own summary |
| GET | `/admin/ratings` | `ratings.moderate` | filter by status, reported, held |
| POST | `/admin/ratings/{uuid}/{publish\|hide\|remove\|restore\|hide_response}` | `ratings.moderate` | reason required |
| POST | `/admin/ratings/{uuid}/reports/{resolve\|dismiss}` | `ratings.moderate` | |

Errors: `RATING_NOT_ELIGIBLE` (403), `RATING_WINDOW_CLOSED` (409), `RATING_EXISTS` (409), `RATING_NOT_EDITABLE` (409),
`RATING_OWN_STORE` (403), `RATING_COMMENT_CONTACT` (422), `RATING_REPORTED` (409), `RATING_RESPONSE_EXISTS` (409),
`RATING_STATUS_CONFLICT` (409).

## A9. Module boundaries

Ratings depends on `Orders\Contracts\RatableOrders`, `Delivery\Contracts\RatableDeliveries`,
`Vendor\Contracts\VendorTenancy` / `StoreRatingAggregates`, `Delivery\Contracts\DriverRatingAggregates` and
`Identity\Contracts\UserDirectory` / `AccountSignals`. It emits `ratings.rating_published` (for notifications later).
**No dependency on Stars in either direction** (arch test).

## A10. Tests

Scenario 18 (customer rates a store), 19 (separately rates the driver), plus: not eligible before completion, after the
window, other people's orders; duplicates; edit window; contact details refused; held by velocity and own-business
link; reports auto-hold; moderation log append-only; aggregates and Bayesian score; replies scoped to the business
(cross-business 404); public view never shows held, hidden or removed ratings or rater phones.

Screens (as built): website `web/apps/customer/e2e/ratings.spec.ts` (empty states, account link, store section,
sign-in redirect) and the BFF validator unit test; app `mobile/apps/customer/test/ratings_test.dart` (rate with
topics and comment, refused comment, edit pre-filled, store summary and report, Pashto at 320 px). Rating itself in
the browser needs a store order completed 72 h after hand-over, so the full flow is covered by the API tests and the
app widget tests against recorded responses.

---

# Part B. Verticals: real estate, vehicles, handicrafts

Categories already carry `vertical` (`general`, `real_estate`, `vehicles`, `handicrafts`, `food`, `grocery`). A
vertical adds **structured details** (1:1) to a listing in that category so customers can filter and compare.

| Vertical | Details | How it is bought |
|---|---|---|
| Handicrafts | origin province, artisan name (optional), materials, technique, handmade declaration | Ordinary product (cart, checkout, delivery) or auction |
| Vehicles | make, model, year, mileage, fuel, transmission, plate province, customs cleared; VIN private (seller and moderators only) | **Enquiry**: "Call / message the seller", no cart; or auction with cash at handover (Phase 10) |
| Real estate | purpose (sale / rent), property type, area m², rooms, floor, deed (yes / type), features, location | **Enquiry** only; or auction (sale only) |

Decisions taken (from `DATABASE_SCHEMA.md` §13 recommendations, recorded here for owner review):
1. Details are **1:1 extensions** of the parent (`listable_type` `product` | `auction`), one table per vertical:
   `property_details`, `vehicle_details`, `handicraft_details`.
2. Separate image tables are **dropped**: details reuse the parent's images (`product_images`, `auction_images`).
3. Real estate and vehicle **products** are enquiry-only: they cannot be added to the cart (`OFFER_ENQUIRY_ONLY`),
   their page shows the store's phone after sign-in. TolBazar takes no commission on enquiries in v1.
4. Non-auction C2C classifieds (`listings` table) are **not built** in Phase 12; customers sell vehicles and property
   by auction. Owner decision requested if classifieds are wanted.

Filters: `filter[vertical]`, and per vertical `filter[make]`, `filter[year_min]`, `filter[purpose]`,
`filter[rooms_min]`, `filter[area_min]`, `filter[province]` on product and auction search.

## B1. As built (Phase 12)

- **Module** `Verticals` with the contract `Verticals\Contracts\VerticalDetails` (validate, save, clear, present,
  filter) and the value object `VerticalFilter`. Catalog and Auctions use only the contract.
- **Tables** `property_details`, `vehicle_details`, `handicraft_details` with `product_id` *or* `auction_id`
  (exactly one, `CHECK num_nonnulls(...) = 1`, unique, `ON DELETE CASCADE`) instead of a polymorphic
  `listable_type`, so the database keeps the foreign keys. Database CHECKs: a property auction must be for sale, a deed
  type needs `has_deed`, handicrafts must be handmade, VIN format; provinces reference `provinces(code)`.
- **Location** is not a detail column: it comes from the parent (store province for products, auction province).
- **Writing**: `details` object on vendor product create/update and on seller auction create/update, validated per
  the category's vertical (errors under `details.*`). A change to the details of an approved product sends it back to
  review. Submitting without required details: product `409 PRODUCT_NOT_READY` (`missing: vertical_details`), auction
  `422 AUCTION_DETAILS_REQUIRED`. Handicraft details are optional.
- **Reading**: `category.vertical` and `details` on product and auction detail responses; public product responses
  also carry `enquiry_only`. The VIN is returned only to the seller (vendor product, own auction) and to moderators.
- **Enquiry only** (config `tolbazar.verticals.enquiry_only`, default `real_estate`, `vehicles`): `PUT /cart/items`
  refuses with `409 OFFER_ENQUIRY_ONLY`, guest-cart merge skips such lines, checkout quotes mark them unavailable.
  `GET /products/{uuid}/contact` (signed in, 30 per hour) returns the phone numbers of the stores offering the
  product; any other product is 404.
- **Filters** are plain query parameters (not `filter[...]`) on `GET /products` and `GET /auctions`:
  `vertical`, vehicles `make`, `year_min`, `year_max`, `fuel`, `transmission`; real estate `purpose`,
  `property_type`, `rooms_min`, `area_min`. Province uses the existing `province` parameter. The `search_offers`
  view and the Meilisearch documents carry the vertical columns; the database, Meilisearch and test engines apply the
  same rules.
- **Screens**: website and app show a details card on product and auction pages and, for enquiry-only products, a
  "Show the store phone number" button instead of Add to cart (sign-in first). The website's search page shows
  vehicle or property filters when the chosen category has that vertical. The app shows the phone number as
  selectable text (no dialer plugin yet).
- **Demo data** (labelled DEMO, demo seeder only): store "Kabul Motors" with a 2015 Toyota Corolla and a flat for rent
  in Karte Char; handicraft details on the Herat rug and the glass vase.
- **Tests**: `backend/tests/Feature/Verticals/VerticalsTest.php` (5 tests: vendor flow with cross-business 404s,
  enquiry-only cart refusal and contact, filters on the database and test engines, auctions with VIN privacy, database
  guards); `web/apps/customer/e2e/verticals.spec.ts` (3 tests); `mobile/apps/customer/test/verticals_test.dart`
  (4 tests) and fixture parsing.
