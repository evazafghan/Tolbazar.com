<?php

namespace App\Modules\Auctions\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;

/** A customer's C2C seller identity (AUCTION_ENGINE.md §1). */
final class SellerProfile extends Model
{
    use HasPublicUuid;

    protected $guarded = ['id', 'uuid', 'user_id', 'status', 'suspended_reason', 'suspended_by'];

    protected $hidden = ['id', 'user_id', 'province_id', 'suspended_by'];

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
