<?php

namespace App\Modules\Finance\Services;

use Illuminate\Support\Facades\DB;

/**
 * Turns business events into journal entries (FINANCE_ENGINE.md §3). Each posting has a fixed
 * idempotency key, so a replayed event never posts twice.
 *
 * T = vendor order total, F = delivery fee, B = T − F (goods), C = sales commission,
 * E = driver earning, D = delivery commission (F = E + D), S = Stars coupon discount (already out of T).
 */
final class Postings
{
    public function __construct(private readonly Ledger $ledger) {}

    /** A TolBazar driver handed over the goods and collected the cash. */
    public function deliveryCash(array $p): void
    {
        if (($p['courier'] ?? null) !== 'platform' || empty($p['driver_id']) || (int) $p['cod'] === 0) {
            return; // a store's own driver: the store holds the cash
        }
        $driver = (int) $p['driver_id'];
        $cod = (int) $p['cod'];
        $fee = (int) $p['fee'];
        $entry = $this->ledger->post('delivery_cash', 'delivery_job', $p['job_uuid'], 'delivery_cash:'.$p['job_uuid'], [
            [Account::driverCodHeld($driver), $cod, 0],
            [Account::ordersInProgress(), 0, $cod - $fee],
            [Account::driverPayable($driver), 0, (int) $p['driver_earning']],
            [Account::commissionRevenue('delivery'), 0, (int) $p['commission']],
        ], 'Cash collected on delivery', currency: $p['currency']);
        $this->commission($p['vendor_order_uuid'], 'delivery', null, $fee, (int) $p['commission'], $p['currency'], (int) $entry->id, false);
    }

    /** A store order completed (return window over): settle the goods and charge the commission. */
    public function settlement(array $p): void
    {
        $vo = $p['vendor_order_uuid'];
        $business = (int) $p['business_id'];
        $base = (int) $p['total'] - (int) $p['delivery_fee'];
        $commission = (int) $p['commission'];
        $entryId = null;
        if ($p['fulfillment_method'] === 'platform_delivery') {
            $entryId = (int) $this->ledger->post('order_settlement', 'vendor_order', $vo, 'settlement:'.$vo, [
                [Account::ordersInProgress(), $base, 0],
                [Account::vendorPayable($business), 0, $base - $commission],
                [Account::commissionRevenue('product'), 0, $commission],
            ], 'Sale settled to the store', currency: $p['currency'])->id;
        } elseif ($commission > 0) {
            // The store took the cash itself: it owes TolBazar the commission.
            $entryId = (int) $this->ledger->post('vendor_commission', 'vendor_order', $vo, 'vendor_commission:'.$vo, [
                [Account::vendorReceivable($business), $commission, 0],
                [Account::commissionRevenue('product'), 0, $commission],
            ], 'Commission on a sale the store was paid for', currency: $p['currency'])->id;
        }
        $stars = (int) ($p['stars_discount'] ?? 0);
        if ($stars > 0) {
            // TolBazar pays the coupon: the store is owed the full price of its goods.
            $this->ledger->post('stars_discount', 'vendor_order', $vo, 'stars_discount:'.$vo, [
                [Account::starsPromotionExpense(), $stars, 0],
                [Account::vendorPayable($business), 0, $stars],
            ], 'Stars coupon discount paid to the store', currency: $p['currency']);
        }
        // Commission is on the price before the coupon.
        $this->commission($vo, 'product', $business, $base + $stars, $commission, $p['currency'], $entryId, (bool) ($p['commission_rule_missing'] ?? false));
    }

    /** An approved refund of a TolBazar-delivered order becomes a debt to the customer. */
    public function refundApproved(array $p): void
    {
        if ($p['fulfillment_method'] !== 'platform_delivery') {
            return; // the store gave the cash back itself; no commission was charged
        }
        $amount = (int) $p['amount'];
        $goods = min($amount, (int) $p['total'] - (int) $p['delivery_fee']);
        $this->ledger->post('refund_approved', 'refund', $p['refund_uuid'], 'refund_approved:'.$p['refund_uuid'], [
            [Account::ordersInProgress(), $goods, 0],
            [Account::refundedDeliveryFees(), $amount - $goods, 0],
            [Account::customerRefundPayable((int) $p['customer_id']), 0, $amount],
        ], 'Refund approved', (int) ($p['actor_id'] ?? 0) ?: null, currency: $p['currency']);
    }

    public function refundPaid(array $p): void
    {
        if ($p['fulfillment_method'] !== 'platform_delivery') {
            return;
        }
        $this->ledger->post('refund_paid', 'refund', $p['refund_uuid'], 'refund_paid:'.$p['refund_uuid'], [
            [Account::customerRefundPayable((int) $p['customer_id']), (int) $p['amount'], 0],
            [Account::cash(), 0, (int) $p['amount']],
        ], 'Refund handed to the customer', (int) ($p['actor_id'] ?? 0) ?: null, currency: $p['currency']);
    }

    /**
     * A won auction completed (buyer has the item, seller has the cash): the seller owes the
     * commission snapshotted at closure (AUCTION_ENGINE.md §5).
     */
    public function auctionCommission(array $p): void
    {
        $tx = $p['transaction_uuid'];
        $amount = (int) $p['commission'];
        $entryId = null;
        if ($amount > 0) {
            $entryId = (int) $this->ledger->post('auction_commission', 'auction_transaction', $tx, 'auction_commission:'.$tx, [
                [Account::sellerCommissionReceivable((int) $p['seller_id']), $amount, 0],
                [Account::commissionRevenue('auction'), 0, $amount],
            ], 'Commission on a completed auction', currency: $p['currency'])->id;
        }
        DB::statement('INSERT INTO commission_transactions (source_type, source_uuid, stream, business_id, rule_missing, base_amount, amount, currency, journal_entry_id)
                       VALUES (?, ?, ?, NULL, ?, ?, ?, ?, ?) ON CONFLICT (source_type, source_uuid, stream) DO NOTHING',
            ['auction_transaction', $tx, 'auction', $p['commission_rule_id'] === null, (int) $p['hammer'], $amount, $p['currency'], $entryId]);
    }

    private function commission(string $voUuid, string $stream, ?int $business, int $base, int $amount, string $currency, ?int $entryId, bool $ruleMissing): void
    {
        DB::statement('INSERT INTO commission_transactions (source_type, source_uuid, stream, business_id, rule_missing, base_amount, amount, currency, journal_entry_id)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) ON CONFLICT (source_type, source_uuid, stream) DO NOTHING',
            ['vendor_order', $voUuid, $stream, $business, $ruleMissing, $base, $amount, $currency, $entryId]);
    }
}
