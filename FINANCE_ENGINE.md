# TolBazar — Finance Engine (Phase 9)

> Expands `SYSTEM_ARCHITECTURE.md` §9.5 (double entry) and `SECURITY_POLICY.md` (four-eyes, append-only ledger).
> Tables: `DATABASE_SCHEMA.md` §12. Endpoints: `API_DOCUMENTATION.md` §3.6.
> **Cash only** (owner, 2026-12-07): no payment provider is contracted, so there are no online payments, provider
> adapters or webhooks yet. Everything below works for cash on delivery and cash at pickup; provider clearing
> accounts are added with the first verified provider.

## 1. Principles

1. Every money movement is one **journal entry** whose lines balance (Σ debit = Σ credit), checked by a commit-time
   database trigger. Entries and lines are **append-only**; a mistake is corrected by a **reversal entry** that points
   at the original (at most one reversal per entry).
2. Amounts are `BIGINT` minor units with a currency (AFN). No floats.
3. Every entry has a source (`delivery_job`, `vendor_order`, `refund`, `cod_remittance`, `vendor_payout`,
   `driver_payout`, `reversal`) and an **idempotency key**, so a replayed event or request never posts twice.
4. Finance reads other modules only through their contracts and outbox events; other modules never write Finance
   tables. Commission rates come only from `commission_rules` (product sales) and `delivery_fee_rules` (delivery,
   Phase 8). Nothing is hardcoded.
5. `account_balances` is a projection updated in the same transaction as the lines and checked nightly.

## 2. Accounts

| Code | Type | Meaning |
|---|---|---|
| `platform:cash` | asset | Cash TolBazar holds (handed in by drivers, paid out to vendors, drivers, customers) |
| `platform:orders_in_progress` | liability | Customers' cash for goods, collected by TolBazar drivers, not yet settled to the store (return window still open) |
| `driver:<id>:cod_held` | asset | Cash a TolBazar driver collected and must hand in |
| `driver:<id>:payable` | liability | Earnings TolBazar owes the driver |
| `vendor:<id>:payable` | liability | What TolBazar owes the business (settled sales minus commission) |
| `vendor:<id>:receivable` | asset | Commission the business owes TolBazar on sales where the store took the cash itself |
| `customer:<id>:refund_payable` | liability | Approved cash refunds not yet handed to the customer |
| `revenue:commission:product` | revenue | Sales commission |
| `revenue:commission:delivery` | revenue | TolBazar's share of the delivery fee |
| `expense:refunded_delivery_fees` | expense | Delivery fees given back to customers on returns |

Accounts are created on first use (`code` unique).

## 3. Postings

Let *T* = vendor order total, *F* = delivery fee, *B* = *T* − *F* (goods, after the store's discounts), *C* = sales
commission, *E* = driver earning, *D* = delivery commission (*F* = *E* + *D*).

| When | Event | Entry |
|---|---|---|
| A TolBazar driver delivers and collects the cash | `delivery.job_delivered` (courier platform) | Dr `driver:cod_held` *T* / Cr `orders_in_progress` *B*, Cr `driver:payable` *E*, Cr `revenue:commission:delivery` *D* |
| A store order completes (return window over) — TolBazar delivery | `orders.vendor_order_completed` | Dr `orders_in_progress` *B* / Cr `vendor:payable` *B* − *C*, Cr `revenue:commission:product` *C* |
| A store order completes — store delivery or pickup (the store has the cash) | `orders.vendor_order_completed` | Dr `vendor:receivable` *C* / Cr `revenue:commission:product` *C* (nothing if *C* = 0) |
| A refund is approved — TolBazar delivery | `orders.refund_approved` | Dr `orders_in_progress` *B*, Dr `expense:refunded_delivery_fees` *F* / Cr `customer:refund_payable` *T* |
| The refund is handed to the customer | `orders.refund_paid` | Dr `customer:refund_payable` / Cr `platform:cash` |
| A refund is approved — store delivery or pickup | `orders.refund_approved` | none: the store gave the cash back when it took the goods; commission was never charged because the order never completed. The refund is closed with an audit record |
| A driver hands in cash | `POST /admin/finance/cod-remittances` | Dr `platform:cash` / Cr `driver:cod_held` |
| A driver is paid | driver payout, paid | Dr `driver:payable` / Cr `platform:cash` (method `cash`) or Cr `driver:cod_held` (method `cod_offset`: the driver keeps it from cash they hold) |
| A business is paid | vendor payout, paid | Dr `vendor:payable` *X* + *R* / Cr `vendor:receivable` *R*, Cr `platform:cash` *X* (any commission the business owes, *R*, is netted) |
| A correction | `POST /admin/finance/journal/{e}/reverse` | the original lines with debit and credit swapped |

Commission is charged **at completion**, so a returned order never pays commission and no commission needs reversing.

## 4. Commission rules

- `commission_rules`: stream `product` (delivery commission stays on `delivery_fee_rules`), scope `global` | `category` |
  `business`, `rate_bps`, validity, priority.
- **Snapshot at order placement, per item**: the business rule, else the rule of the item's category or its nearest
  ancestor, else the global rule; ties go to the higher priority, then the newer rule. The rule id and basis points are
  stored on `order_items`, so later rule changes never rewrite an order.
- **Amount at completion**: *C* = Σ floor(line total × bps / 10 000), stored on `vendor_orders.commission_amount` by
  Orders and sent with the completion event.
- No matching rule → 0 bps and no rule id; such orders are listed for finance staff (`GET /admin/finance/commission-gaps`).
- **Four-eyes**: a new rule is `pending` until a different admin approves it. Retiring a rule ends its validity (one
  admin, audited; the orders keep their snapshot). `categories.commission_bps_default` is not used.

## 5. Payouts, cash hand-in and refunds

| Flow | Steps | Four-eyes |
|---|---|---|
| Vendor payout | Owner requests an amount ≤ available (`payable` − `receivable` − requested/approved payouts) → finance approves → a **different** finance admin marks it paid (journal) | approve ≠ pay |
| Driver payout | Finance creates it (≤ `driver:payable`) → a **different** finance admin marks it paid | create ≠ pay |
| Cash hand-in | Finance records the amount received (≤ `driver:cod_held`) | audited; reconciled nightly |
| Refund | Created by Orders when a store accepts a return → finance approves; above `finance.refund_second_approval_over` a **second, different** admin approves → paid (cash handed over) | second approval above the threshold |

All write endpoints take an `Idempotency-Key`.

## 6. Reconciliation (`finance:reconcile`, nightly)

- **ledger**: every entry balances, the trial balance is zero, and `account_balances` equals Σ lines per account.
- **cod_driver**: for the day, the cash on delivered TolBazar-driver jobs (Delivery contract) equals the cash posted to
  `driver:*:cod_held` for those jobs. A difference is recorded as `open` for finance staff to resolve.

Results go to `financial_reconciliations`; mismatches are logged at error level.

## 7. Visibility

- Vendors: statement (completed sales, commission, payouts, balance) and their own payouts, business-scoped (404 across
  businesses).
- Drivers: what TolBazar owes them and the cash they hold, in `/driver/earnings`.
- Finance admins: journal, accounts and balances, payouts, cash hand-ins, refunds, reconciliations, commission gaps.

## 8. Deferred

| Item | When |
|---|---|
| Online payments, provider clearing accounts, webhooks, `payments` table | first contracted provider |
| Customer store credit, wallets | with a provider or Stars (Phase 11) |
| Bank accounts per business, payout files | with a bank partner |
| Finance screens | Phase 13 (APIs now) |
| Invoicing businesses that owe commission | later; netted against payouts now |
