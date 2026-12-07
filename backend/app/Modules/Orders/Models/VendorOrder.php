<?php

namespace App\Modules\Orders\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** One store's part of an order. Status changes only through OrderTransitions. */
final class VendorOrder extends Model
{
    use HasPublicUuid;

    protected $guarded = ['id', 'uuid'];

    protected $hidden = ['id', 'order_id', 'business_id', 'store_id', 'pickup_code_hash', 'pickup_attempts', 'commission_rule_id'];

    protected function casts(): array
    {
        return [
            'subtotal_amount' => 'integer', 'delivery_fee_amount' => 'integer', 'discount_amount' => 'integer',
            'stars_discount_amount' => 'integer', 'total_amount' => 'integer', 'pickup_attempts' => 'integer',
            'eta_min_minutes' => 'integer', 'eta_max_minutes' => 'integer',
            'accept_by' => 'datetime', 'accepted_at' => 'datetime', 'ready_at' => 'datetime', 'handed_over_at' => 'datetime',
            'completed_at' => 'datetime', 'cancelled_at' => 'datetime', 'return_requested_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    public function history(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('id');
    }

    public function cancellation(): HasOne
    {
        return $this->hasOne(OrderCancellation::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class, 'refundable_id')->where('refundable_type', 'vendor_order')->orderBy('id');
    }
}
