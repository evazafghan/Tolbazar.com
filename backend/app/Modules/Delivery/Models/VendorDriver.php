<?php

namespace App\Modules\Delivery\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;

final class VendorDriver extends Model
{
    use HasPublicUuid;

    protected $table = 'vendor_drivers';

    protected $guarded = ['id', 'uuid'];

    protected $hidden = ['id', 'business_id', 'user_id', 'last_location', 'created_by'];

    protected function casts(): array
    {
        return ['rating_count' => 'integer', 'last_location_at' => 'datetime'];
    }
}
