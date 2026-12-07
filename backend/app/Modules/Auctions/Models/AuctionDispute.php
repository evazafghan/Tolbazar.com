<?php

namespace App\Modules\Auctions\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;

final class AuctionDispute extends Model
{
    use HasPublicUuid;

    protected $guarded = ['*'];

    protected $hidden = ['id', 'auction_transaction_id', 'opened_by', 'resolved_by'];

    protected function casts(): array
    {
        return ['resolved_at' => 'immutable_datetime'];
    }
}
