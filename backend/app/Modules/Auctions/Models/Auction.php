<?php

namespace App\Modules\Auctions\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A C2C auction (AUCTION_ENGINE.md §2). Prices are minor units. Bids change it only through
 * Services\BidPlacer (row lock); status only through Services\AuctionWorkflow / AuctionCloser.
 */
final class Auction extends Model
{
    use HasPublicUuid;

    public const EDITABLE = ['draft'];

    protected $guarded = ['*'];

    protected $hidden = ['id', 'seller_id', 'category_id', 'province_id', 'district_id', 'current_winner_bid_id',
        'moderated_by', 'cancelled_by', 'created_ip', 'reserve_price_amount'];

    protected function casts(): array
    {
        return [
            'title' => 'array', 'description' => 'array',
            'starting_price_amount' => 'integer', 'reserve_price_amount' => 'integer', 'min_increment_amount' => 'integer',
            'current_price_amount' => 'integer', 'bid_count' => 'integer', 'extensions_used' => 'integer',
            'snipe_window_seconds' => 'integer', 'snipe_extension_seconds' => 'integer', 'max_extensions' => 'integer',
            'allows_pickup' => 'boolean', 'allows_seller_delivery' => 'boolean',
            'starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime', 'original_ends_at' => 'immutable_datetime',
            'submitted_at' => 'immutable_datetime', 'moderated_at' => 'immutable_datetime', 'closed_at' => 'immutable_datetime',
        ];
    }

    public function images(): HasMany
    {
        return $this->hasMany(AuctionImage::class)->orderBy('sort')->orderBy('id');
    }

    /** The lowest amount the next bid may be. */
    public function minimumBid(): int
    {
        return $this->current_price_amount === null ? $this->starting_price_amount : $this->current_price_amount + $this->min_increment_amount;
    }

    public function reserveMet(): bool
    {
        return $this->current_price_amount !== null && $this->current_price_amount >= ($this->reserve_price_amount ?? $this->starting_price_amount);
    }
}
