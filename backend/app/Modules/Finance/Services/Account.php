<?php

namespace App\Modules\Finance\Services;

/** A ledger account by code (FINANCE_ENGINE.md §2). Created on first use. */
final readonly class Account
{
    private function __construct(
        public string $code,
        public string $type,
        public string $ownerType,
        public ?int $ownerId,
    ) {}

    public static function cash(): self
    {
        return new self('platform:cash', 'asset', 'platform', null);
    }

    public static function ordersInProgress(): self
    {
        return new self('platform:orders_in_progress', 'liability', 'platform', null);
    }

    public static function driverCodHeld(int $driverId): self
    {
        return new self("driver:$driverId:cod_held", 'asset', 'driver', $driverId);
    }

    public static function driverPayable(int $driverId): self
    {
        return new self("driver:$driverId:payable", 'liability', 'driver', $driverId);
    }

    public static function vendorPayable(int $businessId): self
    {
        return new self("vendor:$businessId:payable", 'liability', 'business', $businessId);
    }

    public static function vendorReceivable(int $businessId): self
    {
        return new self("vendor:$businessId:receivable", 'asset', 'business', $businessId);
    }

    public static function customerRefundPayable(int $userId): self
    {
        return new self("customer:$userId:refund_payable", 'liability', 'customer', $userId);
    }

    /** Auction commission a C2C seller owes TolBazar (AUCTION_ENGINE.md §5). */
    public static function sellerCommissionReceivable(int $userId): self
    {
        return new self("customer:$userId:commission_receivable", 'asset', 'customer', $userId);
    }

    public static function commissionRevenue(string $stream): self
    {
        return new self("revenue:commission:$stream", 'revenue', 'platform', null);
    }

    /** Stars coupon discounts TolBazar pays for (STARS_ENGINE.md §6). */
    public static function starsPromotionExpense(): self
    {
        return new self('expense:promotions:stars', 'expense', 'platform', null);
    }

    public static function refundedDeliveryFees(): self
    {
        return new self('expense:refunded_delivery_fees', 'expense', 'platform', null);
    }

    /** An account as stored (for reversals). */
    public static function fromRow(string $code, string $type, string $ownerType, ?int $ownerId): self
    {
        return new self($code, $type, $ownerType, $ownerId);
    }

    /** Debit-normal accounts show Σ debit − Σ credit; the others the opposite. */
    public function natural(int $rawBalance): int
    {
        return in_array($this->type, ['asset', 'expense'], true) ? $rawBalance : -$rawBalance;
    }

    public static function naturalFor(string $type, int $rawBalance): int
    {
        return in_array($type, ['asset', 'expense'], true) ? $rawBalance : -$rawBalance;
    }
}
