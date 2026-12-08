<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Stars coupons (STARS_ENGINE.md §6): TolBazar pays the store the coupon discount when the
 * store order completes (Dr expense:promotions:stars / Cr vendor payable).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        ALTER TABLE journal_entries DROP CONSTRAINT journal_entries_entry_type_check,
          ADD CONSTRAINT journal_entries_entry_type_check CHECK (entry_type IN ('delivery_cash','order_settlement','vendor_commission',
            'refund_approved','refund_paid','cod_remittance','driver_payout','vendor_payout','reversal',
            'auction_commission','seller_commission_payment','stars_discount'));
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
        ALTER TABLE journal_entries DROP CONSTRAINT journal_entries_entry_type_check,
          ADD CONSTRAINT journal_entries_entry_type_check CHECK (entry_type IN ('delivery_cash','order_settlement','vendor_commission',
            'refund_approved','refund_paid','cod_remittance','driver_payout','vendor_payout','reversal',
            'auction_commission','seller_commission_payment'));
        SQL);
    }
};
