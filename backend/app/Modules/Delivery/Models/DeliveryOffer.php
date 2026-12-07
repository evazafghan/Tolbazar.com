<?php

namespace App\Modules\Delivery\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;

final class DeliveryOffer extends Model
{
    use HasPublicUuid;

    protected $table = 'delivery_offers';

    protected $guarded = ['id', 'uuid'];

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['wave' => 'integer', 'distance_m' => 'integer', 'expires_at' => 'datetime', 'responded_at' => 'datetime'];
    }
}
