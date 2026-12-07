<?php

namespace App\Modules\Delivery\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;

final class FeeRule extends Model
{
    use HasPublicUuid;

    protected $table = 'delivery_fee_rules';

    protected $guarded = ['id', 'uuid'];

    protected $hidden = ['id', 'zone_id', 'created_by'];

    protected function casts(): array
    {
        return ['base_amount' => 'integer', 'per_km_amount' => 'integer', 'min_amount' => 'integer', 'max_amount' => 'integer',
            'surge_bps' => 'integer', 'platform_commission_bps' => 'integer', 'priority' => 'integer', 'is_active' => 'boolean',
            'valid_from' => 'datetime', 'valid_to' => 'datetime'];
    }
}
