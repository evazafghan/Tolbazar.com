#!/usr/bin/env bash
# TolBazar Phase 1 — schema invariant validation.
# Applies reference_core.sql to a throwaway database and asserts every invariant
# listed in DATABASE_ERD.md §9, including a real concurrent-bidding test.
# Usage: PGUSER=postgres ./docs/schema/validate_core.sh
set -uo pipefail
DB="${DB:-tolbazar_schema_validation}"
DIR="$(cd "$(dirname "$0")" && pwd)"
PSQL=(psql -X -q -v ON_ERROR_STOP=1 -d "$DB")
pass=0; fail=0

ok()   { echo "PASS  $1"; pass=$((pass+1)); }
bad()  { echo "FAIL  $1"; fail=$((fail+1)); }
expect_ok()   { if "${PSQL[@]}" -c "$2" >/dev/null 2>&1; then ok "$1"; else bad "$1"; fi; }
expect_fail() { if "${PSQL[@]}" -c "$2" >/dev/null 2>&1; then bad "$1 (was accepted)"; else ok "$1"; fi; }
expect_eq()   { local got; got=$("${PSQL[@]}" -tAc "$2" 2>&1); [[ "$got" == "$3" ]] && ok "$1" || bad "$1 (got '$got', want '$3')"; }

dropdb --if-exists "$DB" >/dev/null 2>&1; createdb "$DB"
if "${PSQL[@]}" -f "$DIR/reference_core.sql" >/dev/null; then ok "reference_core.sql applies cleanly on $(psql -XtAc 'show server_version' -d "$DB")"; else bad "DDL apply"; exit 1; fi

# ---------- fixtures ----------
"${PSQL[@]}" >/dev/null <<'SQL'
INSERT INTO users(phone,name) VALUES ('+93700000001','Customer A'),('+93700000002','Customer B'),
  ('+93700000003','Vendor A owner'),('+93700000004','Vendor B owner'),('+93700000005','Platform driver'),
  ('+93700000006','Vendor A driver'),('+93700000007','Vendor B driver');
INSERT INTO businesses(owner_user_id,legal_name,status) VALUES (3,'Vendor A','approved'),(4,'Vendor B','approved');
INSERT INTO stores(business_id,name,status) VALUES (1,'{"en":"A"}','active'),(2,'{"en":"B"}','active');
INSERT INTO drivers(user_id,status) VALUES (5,'approved');
INSERT INTO vendor_drivers(business_id,user_id) VALUES (1,6),(2,7);
INSERT INTO store_products(store_id,sku,price_amount) VALUES (1,'SKU1',100000);
INSERT INTO inventories VALUES (1,10,0);
INSERT INTO ledger_accounts(code,type,owner_type) VALUES
  ('driver:1:cod_held','asset','driver'),('vendor:1:payable','liability','business'),
  ('revenue:commission:product','revenue','platform'),('driver:1:payable','liability','driver'),
  ('revenue:commission:delivery','revenue','platform'),('platform:cash','asset','platform');
SQL

echo "--- Finance (double entry) ---"
expect_ok "balanced COD settlement entry posts (1,100 AFN split 900/100/80/20)" "BEGIN;
  INSERT INTO journal_entries(entry_type,idempotency_key) VALUES ('order_settlement','vo:1:settle');
  INSERT INTO journal_lines(journal_entry_id,ledger_account_id,debit_amount,credit_amount) VALUES
   (1,1,110000,0),(1,2,0,90000),(1,3,0,10000),(1,4,0,8000),(1,5,0,2000); COMMIT;"
expect_fail "unbalanced entry is rejected at commit" "BEGIN;
  INSERT INTO journal_entries(entry_type,idempotency_key) VALUES ('x','bad:1');
  INSERT INTO journal_lines(journal_entry_id,ledger_account_id,debit_amount,credit_amount)
   VALUES (currval('journal_entries_id_seq'),6,500,0),(currval('journal_entries_id_seq'),2,0,499); COMMIT;"
expect_fail "single-line entry is rejected" "BEGIN;
  INSERT INTO journal_entries(entry_type,idempotency_key) VALUES ('x','bad:2');
  INSERT INTO journal_lines(journal_entry_id,ledger_account_id,debit_amount) VALUES (currval('journal_entries_id_seq'),6,500); COMMIT;"
expect_fail "line with both debit and credit is rejected" "INSERT INTO journal_lines(journal_entry_id,ledger_account_id,debit_amount,credit_amount) VALUES (1,6,5,5)"
expect_fail "posted journal line cannot be UPDATEd" "UPDATE journal_lines SET debit_amount=1 WHERE id=1"
expect_fail "posted journal entry cannot be DELETEd" "DELETE FROM journal_entries WHERE id=1"
expect_fail "duplicate settlement (same idempotency key) is rejected" "INSERT INTO journal_entries(entry_type,idempotency_key) VALUES ('order_settlement','vo:1:settle')"
expect_ok "correction via reversal entry posts" "BEGIN;
  INSERT INTO journal_entries(entry_type,idempotency_key,reverses_entry_id) VALUES ('reversal','rev:1',1);
  INSERT INTO journal_lines(journal_entry_id,ledger_account_id,debit_amount,credit_amount)
   SELECT currval('journal_entries_id_seq'),ledger_account_id,credit_amount,debit_amount FROM journal_lines WHERE journal_entry_id=1; COMMIT;"
expect_eq "ledger trial balance is zero" "SELECT SUM(debit_amount)-SUM(credit_amount) FROM journal_lines" "0"

echo "--- Inventory & orders ---"
expect_fail "reserving more than on-hand is rejected" "UPDATE inventories SET reserved=11 WHERE store_product_id=1"
expect_fail "negative stock is rejected" "UPDATE inventories SET on_hand=-1, reserved=0 WHERE store_product_id=1"
expect_fail "order with inconsistent total is rejected" "INSERT INTO orders(user_id,subtotal_amount,delivery_fee_amount,total_amount,idempotency_key) VALUES (1,1000,100,1000,'o:bad')"
expect_ok "parent order + 3 vendor sub-orders with mixed fulfillment" "BEGIN;
  INSERT INTO stores(business_id,name,status,supports_pickup) VALUES (2,'{\"en\":\"B2\"}','active',true);
  INSERT INTO orders(user_id,subtotal_amount,delivery_fee_amount,total_amount,idempotency_key) VALUES (1,300000,20000,320000,'o:1');
  INSERT INTO vendor_orders(order_id,business_id,store_id,fulfillment_method,total_amount) VALUES
    (currval('orders_id_seq'),1,1,'platform_delivery',110000),(currval('orders_id_seq'),2,2,'vendor_delivery',110000),
    (currval('orders_id_seq'),2,currval('stores_id_seq'),'pickup',100000); COMMIT;"
expect_fail "vendor order cannot reference another business's store" "INSERT INTO vendor_orders(order_id,business_id,store_id,fulfillment_method,total_amount) SELECT id,1,2,'pickup',1 FROM orders WHERE idempotency_key='o:1'"

echo "--- Delivery isolation ---"
"${PSQL[@]}" >/dev/null -c "INSERT INTO delivery_jobs(deliverable_type,deliverable_id,mode,business_id) VALUES
  ('vendor_order',1,'platform',NULL),('vendor_order',2,'vendor',2)"
expect_ok   "platform driver assigned to platform job" "INSERT INTO delivery_assignments(delivery_job_id,driver_id) VALUES (1,1)"
expect_fail "second ACTIVE assignment on same job is rejected" "INSERT INTO delivery_assignments(delivery_job_id,driver_id) VALUES (1,1)"
expect_fail "Vendor A driver cannot be assigned to Vendor B job" "INSERT INTO delivery_assignments(delivery_job_id,vendor_driver_id,business_id) VALUES (2,1,1)"
expect_fail "Vendor A driver cannot be smuggled in with Vendor B business_id" "INSERT INTO delivery_assignments(delivery_job_id,vendor_driver_id,business_id) VALUES (2,1,2)"
expect_fail "platform driver cannot take a vendor-delivery job" "INSERT INTO delivery_assignments(delivery_job_id,driver_id) VALUES (2,1)"
expect_fail "assignment with both courier types is rejected" "INSERT INTO delivery_assignments(delivery_job_id,driver_id,vendor_driver_id,business_id) VALUES (2,1,2,2)"
expect_ok   "Vendor B driver assigned to Vendor B job" "INSERT INTO delivery_assignments(delivery_job_id,vendor_driver_id,business_id) VALUES (2,2,2)"
expect_fail "vendor job without business_id is rejected" "INSERT INTO delivery_jobs(deliverable_type,deliverable_id,mode) VALUES ('vendor_order',3,'vendor')"

echo "--- Auctions ---"
"${PSQL[@]}" >/dev/null -c "INSERT INTO auctions(seller_id,starting_price_amount,reserve_price_amount,min_increment_amount,starts_at,ends_at,status)
  VALUES (1,100000,500000,10000,now()-interval '1 hour',now()+interval '1 hour','live')"
expect_fail "seller cannot bid on own auction" "SELECT place_bid(1,1,100000,'k-self')"
expect_fail "bid below starting price is rejected" "SELECT place_bid(1,2,99999,'k-low')"
expect_ok   "valid opening bid accepted" "SELECT place_bid(1,2,100000,'k1')"
expect_fail "bid below current + increment is rejected" "SELECT place_bid(1,7,105000,'k-inc')"
expect_fail "replayed bid (same idempotency key) is rejected" "SELECT place_bid(1,2,200000,'k1')"
expect_fail "bids cannot be modified" "UPDATE auction_bids SET amount=1 WHERE auction_id=1"
expect_fail "bids cannot be deleted" "DELETE FROM auction_bids WHERE auction_id=1"

# Concurrency: 40 bidders race to bid the SAME next-valid amount (110,000). Exactly one may win.
for i in $(seq 10 49); do "${PSQL[@]}" -c "INSERT INTO users(phone,name) VALUES ('+937000001$i','Bidder $i')" >/dev/null; done
seq 10 49 | xargs -P 40 -I{} sh -c "psql -X -q -d $DB -c \"SELECT place_bid(1,(SELECT id FROM users WHERE phone='+937000001{}'),110000,'race-{}')\" >/dev/null 2>&1"
expect_eq "40 concurrent identical bids → exactly 1 accepted" "SELECT count(*) FROM auction_bids WHERE auction_id=1 AND amount=110000" "1"
# Concurrency: 40 bidders each bid a distinct escalating amount in parallel; state must stay consistent.
seq 10 49 | xargs -P 40 -I{} sh -c "psql -X -q -d $DB -c \"SELECT place_bid(1,(SELECT id FROM users WHERE phone='+937000001{}'),{}0000*10,'esc-{}')\" >/dev/null 2>&1"
expect_eq "after parallel escalation: bid_count equals stored bids" "SELECT (SELECT bid_count FROM auctions WHERE id=1)=(SELECT count(*) FROM auction_bids WHERE auction_id=1)" "t"
expect_eq "after parallel escalation: current price = max bid and winner = that bid" "SELECT a.current_price_amount=(SELECT max(amount) FROM auction_bids WHERE auction_id=1) AND b.amount=a.current_price_amount FROM auctions a JOIN auction_bids b ON b.id=a.current_winner_bid_id WHERE a.id=1" "t"
expect_eq "accepted bids are strictly increasing in time order" "SELECT bool_and(amount > prev) FROM (SELECT amount, lag(amount,1,0::bigint) OVER (ORDER BY id) prev FROM auction_bids WHERE auction_id=1) s" "t"

# Anti-sniping: auction ending in 30s with a 120s window must extend.
"${PSQL[@]}" >/dev/null -c "INSERT INTO auctions(seller_id,starting_price_amount,min_increment_amount,starts_at,ends_at,status)
  VALUES (2,1000,100,date_trunc('second',now())-interval '1 hour',date_trunc('second',now())+interval '30 seconds','live')"
expect_ok "late bid accepted in final 30s" "SELECT place_bid(2,1,1000,'snipe')"
expect_eq "late bid extends auction by exactly 120s (anti-snipe)" "SELECT extensions_used||':'||(ends_at-starts_at) FROM auctions WHERE id=2" "1:01:02:30"

# Closure: auction 3 ended with bid below reserve → unsold; auction 4 ended above reserve → won.
"${PSQL[@]}" >/dev/null <<'SQL'
INSERT INTO auctions(seller_id,starting_price_amount,reserve_price_amount,min_increment_amount,starts_at,ends_at,status)
  VALUES (1,1000,5000,100,now()-interval '2 hour',now()+interval '1 hour','live'),
         (1,1000,5000,100,now()-interval '2 hour',now()+interval '1 hour','live');
SELECT place_bid(3,2,2000,'c3'); SELECT place_bid(4,2,6000,'c4');
-- test-only: simulate time passing
UPDATE auctions SET ends_at = now()-interval '1 second' WHERE id IN (3,4);
SQL
expect_eq "closure job closes 2 due auctions" "SELECT close_due_auctions()" "2"
expect_eq "reserve not met → unsold, reserve met → won" "SELECT string_agg(status,',' ORDER BY id) FROM auctions WHERE id IN (3,4)" "unsold,won"
expect_eq "winner recorded correctly" "SELECT buyer_id||':'||hammer_amount FROM auction_transactions WHERE auction_id=4" "2:6000"
expect_eq "closure is idempotent (second run closes 0)" "SELECT close_due_auctions()" "0"
expect_fail "bid after closure is rejected" "SELECT place_bid(4,7,9000,'late')"

echo "--- Stars (loyalty) ---"
"${PSQL[@]}" >/dev/null -c "INSERT INTO customer_star_wallets(user_id) VALUES (1)"
expect_ok   "earn stars for completed vendor order" "INSERT INTO star_transactions(user_id,type,stars,status,idempotency_key) VALUES (1,'earn',50,'pending','rule:purchase:vo:1')"
expect_fail "duplicate event cannot award stars twice" "INSERT INTO star_transactions(user_id,type,stars,status,idempotency_key) VALUES (1,'earn',50,'pending','rule:purchase:vo:1')"
expect_fail "earn with negative stars is rejected" "INSERT INTO star_transactions(user_id,type,stars,idempotency_key) VALUES (1,'earn',-5,'x1')"
expect_fail "redeem with positive stars is rejected" "INSERT INTO star_transactions(user_id,type,stars,idempotency_key) VALUES (1,'redeem',5,'x2')"
expect_ok   "pending → available transition allowed" "UPDATE star_transactions SET status='available' WHERE idempotency_key='rule:purchase:vo:1'"
expect_fail "available → pending (or any other edit) is rejected" "UPDATE star_transactions SET status='pending' WHERE idempotency_key='rule:purchase:vo:1'"
expect_fail "ledger amounts cannot be edited" "UPDATE star_transactions SET stars=5000 WHERE user_id=1"
expect_fail "ledger rows cannot be deleted" "DELETE FROM star_transactions WHERE user_id=1"
expect_fail "wallet cannot go negative" "UPDATE customer_star_wallets SET available=-1 WHERE user_id=1"

echo "--- Ratings (feedback) ---"
expect_ok   "customer rates vendor store for completed order" "INSERT INTO ratings(rater_id,subject_type,subject_id,context_type,context_id,overall) VALUES (1,'store',1,'vendor_order',1,5)"
expect_ok   "customer separately rates the delivery driver" "INSERT INTO ratings(rater_id,subject_type,subject_id,context_type,context_id,overall) VALUES (1,'driver',1,'delivery_assignment',1,4)"
expect_fail "duplicate rating for same transaction is rejected" "INSERT INTO ratings(rater_id,subject_type,subject_id,context_type,context_id,overall) VALUES (1,'store',1,'vendor_order',1,1)"
expect_fail "score outside 1..5 is rejected" "INSERT INTO ratings(rater_id,subject_type,subject_id,context_type,context_id,overall) VALUES (2,'store',1,'vendor_order',1,6)"

echo "-------------------------------------------"
echo "RESULT: $pass passed, $fail failed"
[[ "${KEEP_DB:-0}" == "1" ]] || dropdb "$DB"
[[ $fail -eq 0 ]]
