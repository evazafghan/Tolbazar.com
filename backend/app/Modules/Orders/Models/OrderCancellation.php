<?php

namespace App\Modules\Orders\Models;

use Illuminate\Database\Eloquent\Model;

final class OrderCancellation extends Model
{
    public const UPDATED_AT = null;

    protected $primaryKey = 'vendor_order_id';

    public $incrementing = false;

    protected $guarded = [];

    protected $hidden = ['vendor_order_id', 'actor_id', 'refund_id'];
}
