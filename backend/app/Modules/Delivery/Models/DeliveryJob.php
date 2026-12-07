<?php

namespace App\Modules\Delivery\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;

final class DeliveryJob extends Model
{
    use HasPublicUuid;

    protected $table = 'delivery_jobs';

    protected $guarded = ['id', 'uuid'];

    protected $hidden = ['id', 'deliverable_id', 'business_id', 'store_id', 'pickup_location', 'dropoff_location', 'pickup_zone_id', 'delivery_code_hash'];

    public const LIVE = ['pending', 'offering', 'assigned', 'picked_up'];

    protected function casts(): array
    {
        return ['distance_m' => 'integer', 'wave' => 'integer', 'fee_amount' => 'integer', 'platform_commission_amount' => 'integer',
            'driver_earning_amount' => 'integer', 'cod_amount' => 'integer', 'code_attempts' => 'integer',
            'wave_expires_at' => 'datetime', 'escalated_at' => 'datetime', 'assigned_at' => 'datetime', 'picked_up_at' => 'datetime',
            'delivered_at' => 'datetime', 'ended_at' => 'datetime'];
    }

    public function isPlatform(): bool
    {
        return $this->mode === 'platform';
    }
}
