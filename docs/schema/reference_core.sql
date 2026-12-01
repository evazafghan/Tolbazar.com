-- =====================================================================
-- TolBazar — Phase 1 reference DDL (integrity-critical core subset)
-- PURPOSE: validate that the invariants promised in DATABASE_ERD.md §9
--          can be enforced by PostgreSQL 16. This is a DESIGN artifact.
--          Production schema will be created by Laravel migrations in
--          Phase 3+, which must preserve every constraint below.
-- Money: BIGINT minor units (1 AFN = 100). Time: TIMESTAMPTZ (UTC).
-- =====================================================================

CREATE EXTENSION IF NOT EXISTS pgcrypto;
CREATE EXTENSION IF NOT EXISTS citext;

-- ---------- Identity ----------
CREATE TABLE users (
  id          BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  uuid        UUID NOT NULL UNIQUE DEFAULT gen_random_uuid(),
  phone       VARCHAR(16) NOT NULL UNIQUE CHECK (phone ~ '^\+[1-9][0-9]{7,14}$'),
  name        VARCHAR(120) NOT NULL,
  locale      VARCHAR(5) NOT NULL DEFAULT 'ps-AF' CHECK (locale IN ('ps-AF','fa-AF','en')),
  status      TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active','suspended','banned','pending_deletion')),
  phone_verified_at TIMESTAMPTZ,
  created_at  TIMESTAMPTZ NOT NULL DEFAULT now(),
  updated_at  TIMESTAMPTZ NOT NULL DEFAULT now()
);

-- ---------- Vendor ----------
CREATE TABLE businesses (
  id            BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  uuid          UUID NOT NULL UNIQUE DEFAULT gen_random_uuid(),
  owner_user_id BIGINT NOT NULL REFERENCES users(id),
  legal_name    VARCHAR(200) NOT NULL,
  status        TEXT NOT NULL DEFAULT 'draft' CHECK (status IN ('draft','pending_review','approved','suspended','rejected')),
  created_at    TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE stores (
  id          BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  uuid        UUID NOT NULL UNIQUE DEFAULT gen_random_uuid(),
  business_id BIGINT NOT NULL REFERENCES businesses(id),
  name        JSONB NOT NULL CHECK (jsonb_typeof(name) = 'object'),
  supports_platform_delivery BOOLEAN NOT NULL DEFAULT true,
  supports_vendor_delivery   BOOLEAN NOT NULL DEFAULT false,
  supports_pickup            BOOLEAN NOT NULL DEFAULT false,
  status      TEXT NOT NULL DEFAULT 'draft' CHECK (status IN ('draft','active','paused','closed')),
  UNIQUE (id, business_id)
);

-- ---------- Inventory ----------
CREATE TABLE store_products (
  id           BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  store_id     BIGINT NOT NULL REFERENCES stores(id),
  sku          VARCHAR(64) NOT NULL,
  price_amount BIGINT NOT NULL CHECK (price_amount > 0),
  currency     CHAR(3) NOT NULL DEFAULT 'AFN',
  UNIQUE (store_id, sku)
);

CREATE TABLE inventories (
  store_product_id BIGINT PRIMARY KEY REFERENCES store_products(id),
  on_hand  INTEGER NOT NULL CHECK (on_hand >= 0),
  reserved INTEGER NOT NULL DEFAULT 0 CHECK (reserved >= 0),
  CHECK (reserved <= on_hand)
);

-- ---------- Orders ----------
CREATE TABLE orders (
  id      BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  uuid    UUID NOT NULL UNIQUE DEFAULT gen_random_uuid(),
  user_id BIGINT NOT NULL REFERENCES users(id),
  subtotal_amount       BIGINT NOT NULL CHECK (subtotal_amount >= 0),
  delivery_fee_amount   BIGINT NOT NULL DEFAULT 0 CHECK (delivery_fee_amount >= 0),
  discount_amount       BIGINT NOT NULL DEFAULT 0 CHECK (discount_amount >= 0),
  stars_discount_amount BIGINT NOT NULL DEFAULT 0 CHECK (stars_discount_amount >= 0),
  total_amount          BIGINT NOT NULL CHECK (total_amount >= 0),
  idempotency_key VARCHAR(64) NOT NULL UNIQUE,
  CHECK (total_amount = subtotal_amount + delivery_fee_amount - discount_amount - stars_discount_amount)
);

CREATE TABLE vendor_orders (
  id          BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  uuid        UUID NOT NULL UNIQUE DEFAULT gen_random_uuid(),
  order_id    BIGINT NOT NULL REFERENCES orders(id),
  business_id BIGINT NOT NULL REFERENCES businesses(id),
  store_id    BIGINT NOT NULL,
  fulfillment_method TEXT NOT NULL CHECK (fulfillment_method IN ('platform_delivery','vendor_delivery','pickup')),
  status      TEXT NOT NULL DEFAULT 'placed' CHECK (status IN (
                'pending_payment','placed','accepted','preparing','ready','out_for_delivery',
                'ready_for_pickup','delivered','picked_up','completed','rejected','cancelled',
                'return_requested','returned','refunded')),
  total_amount BIGINT NOT NULL CHECK (total_amount >= 0),
  FOREIGN KEY (store_id, business_id) REFERENCES stores(id, business_id),
  UNIQUE (id, business_id)
);
CREATE INDEX vendor_orders_business_status_ix ON vendor_orders(business_id, status);

-- ---------- Delivery: two SEPARATE courier tables ----------
CREATE TABLE drivers (                      -- independent platform drivers
  id      BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  user_id BIGINT NOT NULL UNIQUE REFERENCES users(id),
  status  TEXT NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','approved','suspended','rejected')),
  availability TEXT NOT NULL DEFAULT 'offline' CHECK (availability IN ('offline','online','busy'))
);

CREATE TABLE vendor_drivers (               -- belong to exactly one business
  id          BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  business_id BIGINT NOT NULL REFERENCES businesses(id),
  user_id     BIGINT NOT NULL REFERENCES users(id),
  status      TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active','inactive')),
  UNIQUE (business_id, user_id),
  UNIQUE (id, business_id)
);

CREATE TABLE delivery_jobs (
  id               BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  uuid             UUID NOT NULL UNIQUE DEFAULT gen_random_uuid(),
  deliverable_type TEXT NOT NULL CHECK (deliverable_type IN ('vendor_order','auction_transaction')),
  deliverable_id   BIGINT NOT NULL,
  mode             TEXT NOT NULL CHECK (mode IN ('platform','vendor')),
  business_id      BIGINT REFERENCES businesses(id),
  status           TEXT NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','offering','assigned','picked_up','delivered','failed','cancelled')),
  fee_amount       BIGINT NOT NULL DEFAULT 0 CHECK (fee_amount >= 0),
  cod_amount       BIGINT NOT NULL DEFAULT 0 CHECK (cod_amount >= 0),
  CHECK ((mode = 'vendor') = (business_id IS NOT NULL))
);
CREATE UNIQUE INDEX delivery_jobs_one_live_per_deliverable
  ON delivery_jobs(deliverable_type, deliverable_id) WHERE status NOT IN ('cancelled','failed');

CREATE TABLE delivery_assignments (
  id               BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  delivery_job_id  BIGINT NOT NULL REFERENCES delivery_jobs(id),
  driver_id        BIGINT REFERENCES drivers(id),
  vendor_driver_id BIGINT,
  business_id      BIGINT,
  status           TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active','completed','reassigned','cancelled')),
  assigned_at      TIMESTAMPTZ NOT NULL DEFAULT now(),
  CHECK (num_nonnulls(driver_id, vendor_driver_id) = 1),
  CHECK ((vendor_driver_id IS NULL) = (business_id IS NULL)),
  FOREIGN KEY (vendor_driver_id, business_id) REFERENCES vendor_drivers(id, business_id)
);
CREATE UNIQUE INDEX delivery_assignments_one_active
  ON delivery_assignments(delivery_job_id) WHERE status = 'active';

-- Courier type must match job mode; vendor courier must belong to the job's business.
CREATE FUNCTION trg_assignment_matches_job() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE j delivery_jobs%ROWTYPE;
BEGIN
  SELECT * INTO j FROM delivery_jobs WHERE id = NEW.delivery_job_id;
  IF j.mode = 'platform' AND NEW.driver_id IS NULL THEN
    RAISE EXCEPTION 'platform job requires a platform driver' USING ERRCODE = 'check_violation';
  END IF;
  IF j.mode = 'vendor' AND (NEW.vendor_driver_id IS NULL OR NEW.business_id <> j.business_id) THEN
    RAISE EXCEPTION 'vendor job requires a vendor driver of the same business' USING ERRCODE = 'check_violation';
  END IF;
  RETURN NEW;
END $$;
CREATE TRIGGER assignment_matches_job BEFORE INSERT OR UPDATE ON delivery_assignments
  FOR EACH ROW EXECUTE FUNCTION trg_assignment_matches_job();

-- ---------- Auctions ----------
CREATE TABLE auctions (
  id         BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  uuid       UUID NOT NULL UNIQUE DEFAULT gen_random_uuid(),
  seller_id  BIGINT NOT NULL REFERENCES users(id),
  starting_price_amount BIGINT NOT NULL CHECK (starting_price_amount > 0),
  reserve_price_amount  BIGINT CHECK (reserve_price_amount IS NULL OR reserve_price_amount >= starting_price_amount),
  min_increment_amount  BIGINT NOT NULL CHECK (min_increment_amount > 0),
  current_price_amount  BIGINT,
  current_winner_bid_id BIGINT,
  bid_count  INTEGER NOT NULL DEFAULT 0,
  starts_at  TIMESTAMPTZ NOT NULL,
  ends_at    TIMESTAMPTZ NOT NULL,
  snipe_window_seconds    INTEGER NOT NULL DEFAULT 120 CHECK (snipe_window_seconds >= 0),
  snipe_extension_seconds INTEGER NOT NULL DEFAULT 120 CHECK (snipe_extension_seconds >= 0),
  max_extensions          INTEGER NOT NULL DEFAULT 10,
  extensions_used         INTEGER NOT NULL DEFAULT 0,
  status     TEXT NOT NULL DEFAULT 'draft' CHECK (status IN ('draft','pending_review','scheduled','live','closing','won','unsold','cancelled','rejected')),
  closed_at  TIMESTAMPTZ,
  CHECK (ends_at > starts_at)
);
CREATE INDEX auctions_live_ending_ix ON auctions(ends_at) WHERE status = 'live';

CREATE TABLE auction_bids (
  id         BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  auction_id BIGINT NOT NULL REFERENCES auctions(id),
  bidder_id  BIGINT NOT NULL REFERENCES users(id),
  amount     BIGINT NOT NULL CHECK (amount > 0),
  idempotency_key VARCHAR(64) NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT clock_timestamp(),
  UNIQUE (bidder_id, idempotency_key)
);
CREATE INDEX auction_bids_auction_amount_ix ON auction_bids(auction_id, amount DESC);
ALTER TABLE auctions ADD FOREIGN KEY (current_winner_bid_id) REFERENCES auction_bids(id);

CREATE FUNCTION trg_no_self_bid() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
  IF EXISTS (SELECT 1 FROM auctions WHERE id = NEW.auction_id AND seller_id = NEW.bidder_id) THEN
    RAISE EXCEPTION 'seller cannot bid on own auction' USING ERRCODE = 'check_violation';
  END IF;
  RETURN NEW;
END $$;
CREATE TRIGGER no_self_bid BEFORE INSERT ON auction_bids FOR EACH ROW EXECUTE FUNCTION trg_no_self_bid();

-- Generic append-only guard (reused for bids, ledger, stars)
CREATE FUNCTION trg_append_only() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
  RAISE EXCEPTION '% is append-only', TG_TABLE_NAME USING ERRCODE = 'insufficient_privilege';
END $$;
CREATE TRIGGER auction_bids_append_only BEFORE UPDATE OR DELETE ON auction_bids
  FOR EACH ROW EXECUTE FUNCTION trg_append_only();

-- Reference implementation of the bid algorithm (SYSTEM_ARCHITECTURE §9.3).
-- Production will implement the same steps in a Laravel Action inside DB::transaction().
CREATE FUNCTION place_bid(p_auction BIGINT, p_bidder BIGINT, p_amount BIGINT, p_key VARCHAR)
RETURNS BIGINT LANGUAGE plpgsql AS $$
DECLARE a auctions%ROWTYPE; v_min BIGINT; v_bid BIGINT; v_now TIMESTAMPTZ := clock_timestamp();
BEGIN
  SELECT * INTO a FROM auctions WHERE id = p_auction FOR UPDATE;          -- serialize bids per auction
  IF a.status <> 'live' OR v_now < a.starts_at OR v_now >= a.ends_at THEN
    RAISE EXCEPTION 'auction not open' USING ERRCODE = 'check_violation';
  END IF;
  v_min := CASE WHEN a.current_price_amount IS NULL THEN a.starting_price_amount
                ELSE a.current_price_amount + a.min_increment_amount END;
  IF p_amount < v_min THEN
    RAISE EXCEPTION 'bid below minimum %', v_min USING ERRCODE = 'check_violation';
  END IF;
  INSERT INTO auction_bids(auction_id, bidder_id, amount, idempotency_key)
    VALUES (p_auction, p_bidder, p_amount, p_key) RETURNING id INTO v_bid;
  UPDATE auctions SET current_price_amount = p_amount, current_winner_bid_id = v_bid,
         bid_count = bid_count + 1,
         ends_at = CASE WHEN ends_at - v_now < make_interval(secs => snipe_window_seconds)
                         AND extensions_used < max_extensions
                        THEN ends_at + make_interval(secs => snipe_extension_seconds) ELSE ends_at END,
         extensions_used = CASE WHEN ends_at - v_now < make_interval(secs => snipe_window_seconds)
                         AND extensions_used < max_extensions
                        THEN extensions_used + 1 ELSE extensions_used END
   WHERE id = p_auction;
  RETURN v_bid;
END $$;

CREATE TABLE auction_transactions (
  id             BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  auction_id     BIGINT NOT NULL UNIQUE REFERENCES auctions(id),
  buyer_id       BIGINT NOT NULL REFERENCES users(id),
  seller_id      BIGINT NOT NULL REFERENCES users(id),
  winning_bid_id BIGINT NOT NULL UNIQUE REFERENCES auction_bids(id),
  hammer_amount  BIGINT NOT NULL CHECK (hammer_amount > 0),
  status TEXT NOT NULL DEFAULT 'awaiting_payment' CHECK (status IN ('awaiting_payment','awaiting_fulfillment','completed','payment_failed','disputed','refunded','cancelled')),
  CHECK (buyer_id <> seller_id)
);

-- Idempotent closure (scheduler). Safe to run concurrently / repeatedly.
CREATE FUNCTION close_due_auctions() RETURNS INTEGER LANGUAGE plpgsql AS $$
DECLARE a auctions%ROWTYPE; b auction_bids%ROWTYPE; n INTEGER := 0;
BEGIN
  FOR a IN SELECT * FROM auctions WHERE status = 'live' AND ends_at <= clock_timestamp()
           ORDER BY id FOR UPDATE SKIP LOCKED LOOP
    SELECT * INTO b FROM auction_bids WHERE id = a.current_winner_bid_id;
    IF b.id IS NOT NULL AND b.amount >= COALESCE(a.reserve_price_amount, a.starting_price_amount) THEN
      UPDATE auctions SET status = 'won', closed_at = clock_timestamp() WHERE id = a.id;
      INSERT INTO auction_transactions(auction_id, buyer_id, seller_id, winning_bid_id, hammer_amount)
        VALUES (a.id, b.bidder_id, a.seller_id, b.id, b.amount);
    ELSE
      UPDATE auctions SET status = 'unsold', closed_at = clock_timestamp() WHERE id = a.id;
    END IF;
    n := n + 1;
  END LOOP;
  RETURN n;
END $$;

-- ---------- Stars (loyalty points) ----------
CREATE TABLE customer_star_wallets (
  user_id   BIGINT PRIMARY KEY REFERENCES users(id),
  available INTEGER NOT NULL DEFAULT 0 CHECK (available >= 0),
  pending   INTEGER NOT NULL DEFAULT 0 CHECK (pending >= 0),
  total_earned   INTEGER NOT NULL DEFAULT 0,
  total_redeemed INTEGER NOT NULL DEFAULT 0,
  total_expired  INTEGER NOT NULL DEFAULT 0,
  is_frozen BOOLEAN NOT NULL DEFAULT false
);

CREATE TABLE star_transactions (
  id      BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  user_id BIGINT NOT NULL REFERENCES users(id),
  type    TEXT NOT NULL CHECK (type IN ('earn','redeem','expire','admin_award','admin_deduction','refund_reversal','promo_bonus')),
  stars   INTEGER NOT NULL CHECK (stars <> 0),
  status  TEXT NOT NULL DEFAULT 'available' CHECK (status IN ('pending','available','void')),
  idempotency_key VARCHAR(128) NOT NULL UNIQUE,
  source_type TEXT, source_id BIGINT,
  expires_at  TIMESTAMPTZ,
  created_at  TIMESTAMPTZ NOT NULL DEFAULT now(),
  CHECK (CASE WHEN type IN ('earn','admin_award','promo_bonus') THEN stars > 0 ELSE stars < 0 END)
);
CREATE INDEX star_tx_user_ix ON star_transactions(user_id, created_at DESC);

-- Only allowed mutation: status pending -> available|void. Everything else is append-only.
CREATE FUNCTION trg_star_tx_guard() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
  IF TG_OP = 'DELETE' THEN RAISE EXCEPTION 'star_transactions is append-only' USING ERRCODE = 'insufficient_privilege'; END IF;
  IF OLD.status <> 'pending' OR NEW.status NOT IN ('available','void')
     OR (to_jsonb(NEW) - 'status') <> (to_jsonb(OLD) - 'status') THEN
    RAISE EXCEPTION 'illegal star_transactions update' USING ERRCODE = 'insufficient_privilege';
  END IF;
  RETURN NEW;
END $$;
CREATE TRIGGER star_tx_guard BEFORE UPDATE OR DELETE ON star_transactions
  FOR EACH ROW EXECUTE FUNCTION trg_star_tx_guard();

CREATE TABLE star_lots (
  id         BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  earn_transaction_id BIGINT NOT NULL UNIQUE REFERENCES star_transactions(id),
  user_id    BIGINT NOT NULL REFERENCES users(id),
  original   INTEGER NOT NULL CHECK (original > 0),
  remaining  INTEGER NOT NULL CHECK (remaining >= 0),
  expires_at TIMESTAMPTZ,
  CHECK (remaining <= original)
);
CREATE INDEX star_lots_fifo_ix ON star_lots(user_id, expires_at) WHERE remaining > 0;

-- ---------- Ratings (feedback; NOT Stars) ----------
CREATE TABLE ratings (
  id           BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  rater_id     BIGINT NOT NULL REFERENCES users(id),
  subject_type TEXT NOT NULL CHECK (subject_type IN ('store','driver','vendor_driver','product')),
  subject_id   BIGINT NOT NULL,
  context_type TEXT NOT NULL CHECK (context_type IN ('vendor_order','delivery_assignment','auction_transaction')),
  context_id   BIGINT NOT NULL,
  overall      SMALLINT NOT NULL CHECK (overall BETWEEN 1 AND 5),
  comment      TEXT,
  status       TEXT NOT NULL DEFAULT 'published' CHECK (status IN ('published','pending_moderation','hidden','removed')),
  created_at   TIMESTAMPTZ NOT NULL DEFAULT now(),
  UNIQUE (rater_id, subject_type, subject_id, context_type, context_id)
);

-- ---------- Finance: double-entry ----------
CREATE TABLE ledger_accounts (
  id   BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  code VARCHAR(100) NOT NULL UNIQUE,
  type TEXT NOT NULL CHECK (type IN ('asset','liability','revenue','expense','equity')),
  owner_type TEXT NOT NULL CHECK (owner_type IN ('platform','business','driver','customer')),
  owner_id   BIGINT,
  currency   CHAR(3) NOT NULL DEFAULT 'AFN'
);

CREATE TABLE journal_entries (
  id         BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  uuid       UUID NOT NULL UNIQUE DEFAULT gen_random_uuid(),
  entry_type VARCHAR(50) NOT NULL,
  source_type TEXT, source_id BIGINT,
  reverses_entry_id BIGINT UNIQUE REFERENCES journal_entries(id),
  idempotency_key VARCHAR(128) NOT NULL UNIQUE,
  memo       TEXT,
  posted_at  TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE journal_lines (
  id                BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  journal_entry_id  BIGINT NOT NULL REFERENCES journal_entries(id),
  ledger_account_id BIGINT NOT NULL REFERENCES ledger_accounts(id),
  debit_amount  BIGINT NOT NULL DEFAULT 0 CHECK (debit_amount >= 0),
  credit_amount BIGINT NOT NULL DEFAULT 0 CHECK (credit_amount >= 0),
  CHECK ((debit_amount > 0) <> (credit_amount > 0))
);
CREATE INDEX journal_lines_entry_ix ON journal_lines(journal_entry_id);
CREATE INDEX journal_lines_account_ix ON journal_lines(ledger_account_id);

CREATE FUNCTION trg_entry_balanced() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE d BIGINT; c BIGINT; n INTEGER;
BEGIN
  SELECT COALESCE(SUM(debit_amount),0), COALESCE(SUM(credit_amount),0), COUNT(*)
    INTO d, c, n FROM journal_lines WHERE journal_entry_id = NEW.journal_entry_id;
  IF n < 2 OR d <> c THEN
    RAISE EXCEPTION 'journal entry % unbalanced (debit %, credit %, lines %)', NEW.journal_entry_id, d, c, n
      USING ERRCODE = 'check_violation';
  END IF;
  RETURN NULL;
END $$;
CREATE CONSTRAINT TRIGGER entry_balanced AFTER INSERT ON journal_lines
  DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION trg_entry_balanced();

CREATE TRIGGER journal_entries_append_only BEFORE UPDATE OR DELETE ON journal_entries
  FOR EACH ROW EXECUTE FUNCTION trg_append_only();
CREATE TRIGGER journal_lines_append_only BEFORE UPDATE OR DELETE ON journal_lines
  FOR EACH ROW EXECUTE FUNCTION trg_append_only();
