<?php

namespace App\Modules\Orders\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;

/** A server-computed checkout quote that an order can be placed from until it expires. */
final class CheckoutSession extends Model
{
    use HasPublicUuid;

    protected $guarded = ['id', 'uuid'];

    protected $hidden = ['id', 'user_id', 'address_id', 'order_id'];

    protected function casts(): array
    {
        return [
            'fulfillment' => 'array', 'lines' => 'array', 'quote' => 'array', 'placeable' => 'boolean',
            'total_amount' => 'integer', 'expires_at' => 'datetime',
        ];
    }
}
