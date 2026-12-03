<?php

namespace App\Modules\Inventory\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;

/** @property string $status active|committed|released|expired */
final class StockReservation extends Model
{
    use HasPublicUuid;

    protected $guarded = ['id', 'uuid'];

    protected $hidden = ['id', 'store_product_id'];

    protected function casts(): array
    {
        return ['qty' => 'integer', 'expires_at' => 'immutable_datetime'];
    }
}
