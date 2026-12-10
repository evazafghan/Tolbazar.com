<?php

namespace App\Modules\Auctions\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** One per won auction: buyer pays the seller in cash at handover (AUCTION_ENGINE.md §4). */
final class AuctionTransaction extends Model
{
    use HasPublicUuid;

    protected $guarded = ['*'];

    protected $hidden = ['id', 'auction_id', 'buyer_id', 'seller_id', 'winning_bid_id', 'commission_rule_id'];

    protected function casts(): array
    {
        return [
            'hammer_amount' => 'integer', 'commission_amount' => 'integer', 'commission_bps_snapshot' => 'integer',
            'payment_due_at' => 'immutable_datetime', 'handed_over_at' => 'immutable_datetime', 'completed_at' => 'immutable_datetime',
        ];
    }

    public function auction(): BelongsTo
    {
        return $this->belongsTo(Auction::class);
    }

    public function dispute(): HasOne
    {
        return $this->hasOne(AuctionDispute::class);
    }
}
