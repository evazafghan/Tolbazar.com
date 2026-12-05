<?php

namespace App\Modules\Orders\Models;

use Illuminate\Database\Eloquent\Model;

/** Append-only order line with price and name snapshots. */
final class OrderItem extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $hidden = ['id', 'vendor_order_id', 'store_product_id', 'reservation_uuid'];

    protected function casts(): array
    {
        return [
            'product_name_snapshot' => 'array', 'variant_snapshot' => 'array', 'image_snapshot' => 'array',
            'unit_price_amount' => 'integer', 'qty' => 'integer', 'discount_amount' => 'integer', 'line_total_amount' => 'integer',
        ];
    }
}
