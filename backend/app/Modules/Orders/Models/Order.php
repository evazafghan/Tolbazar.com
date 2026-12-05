<?php

namespace App\Modules\Orders\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Parent order (customer-facing). Its status is derived from its vendor orders. */
final class Order extends Model
{
    use HasPublicUuid;

    protected $guarded = ['id', 'uuid'];

    protected $hidden = ['id', 'user_id', 'idempotency_key'];

    protected function casts(): array
    {
        return [
            'subtotal_amount' => 'integer', 'delivery_fee_amount' => 'integer', 'discount_amount' => 'integer',
            'stars_discount_amount' => 'integer', 'total_amount' => 'integer', 'stars_redeemed' => 'integer',
            'placed_at' => 'datetime',
        ];
    }

    public function vendorOrders(): HasMany
    {
        return $this->hasMany(VendorOrder::class)->orderBy('id');
    }
}
