<?php

namespace App\Modules\Vendor\Models;

use Illuminate\Database\Eloquent\Model;

/** Vendor-run delivery for one store (fees are vendor configuration, not code). */
final class VendorDeliverySetting extends Model
{
    protected $primaryKey = 'store_id';

    public $incrementing = false;

    protected $guarded = ['store_id'];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'flat_fee_amount' => 'integer',
            'base_fee_amount' => 'integer',
            'per_km_amount' => 'integer',
            'free_over_amount' => 'integer',
            'max_distance_km' => 'decimal:1',
            'delivery_time_min' => 'integer',
            'delivery_time_max' => 'integer',
        ];
    }
}
