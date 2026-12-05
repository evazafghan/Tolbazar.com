<?php

namespace App\Modules\Orders\Models;

use Illuminate\Database\Eloquent\Model;

/** Append-only status trail of a vendor order. */
final class OrderStatusHistory extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'order_status_history';

    protected $guarded = ['id'];

    protected $hidden = ['id', 'vendor_order_id', 'actor_id'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
