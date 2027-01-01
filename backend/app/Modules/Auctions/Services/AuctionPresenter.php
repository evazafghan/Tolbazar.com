<?php

namespace App\Modules\Auctions\Services;

use App\Modules\Auctions\Models\Auction;
use App\Modules\Auctions\Models\AuctionImage;
use App\Modules\Auctions\Models\AuctionTransaction;
use App\Modules\Auctions\Models\SellerProfile;
use App\Modules\Catalog\Contracts\ProductCatalog;
use App\Modules\Geography\Contracts\GeoDirectory;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Shared\Media\ImageProcessor;
use App\Modules\Shared\Support\MoneyPresenter;
use App\Modules\Shared\Support\Translations;
use App\Modules\Verticals\Contracts\VerticalDetails;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * JSON shapes for auctions (AUCTION_ENGINE.md §6). Bidders are masked ("Bidder 1", …) for everyone
 * but themselves; the reserve amount is shown only to the seller; phone numbers only to the buyer
 * and seller of a won auction.
 */
final class AuctionPresenter
{
    /** @var array<int, ?array> */
    private array $categories = [];

    /** @var array<int, ?SellerProfile> */
    private array $sellers = [];

    public function __construct(
        private readonly ProductCatalog $catalog,
        private readonly GeoDirectory $geo,
        private readonly UserDirectory $users,
        private readonly VerticalDetails $verticals,
    ) {}

    public static function iso(mixed $t): ?string
    {
        return $t === null ? null : CarbonImmutable::parse($t)->utc()->toIso8601ZuluString();
    }

    public function auction(Auction $a, ?int $viewerId = null, bool $detail = false, bool $moderator = false): array
    {
        $isSeller = $viewerId !== null && $viewerId === (int) $a->seller_id;
        $leader = $a->current_winner_bid_id ? DB::table('auction_bids')->where('id', $a->current_winner_bid_id)->value('bidder_id') : null;
        $images = $detail ? $a->images : $a->images->take(1);
        $out = [
            'uuid' => $a->uuid, 'number' => $a->number, 'status' => $a->status,
            'title' => Translations::present($a->title), 'condition' => $a->condition,
            'category' => $this->category((int) $a->category_id),
            'province' => $this->geo->provinceById((int) $a->province_id)?->toPublicArray(),
            'seller' => $this->seller((int) $a->seller_id),
            'starting_price' => MoneyPresenter::present($a->starting_price_amount, $a->currency),
            'current_price' => MoneyPresenter::present($a->current_price_amount, $a->currency),
            'minimum_bid' => in_array($a->status, ['live', 'scheduled'], true) ? MoneyPresenter::present($a->minimumBid(), $a->currency) : null,
            'min_increment' => MoneyPresenter::present($a->min_increment_amount, $a->currency),
            'bid_count' => $a->bid_count,
            'reserve' => ['has_reserve' => $a->reserve_price_amount !== null, 'met' => $a->reserveMet()],
            'starts_at' => self::iso($a->starts_at), 'ends_at' => self::iso($a->ends_at),
            'extensions_used' => $a->extensions_used,
            'fulfillment' => ['pickup' => $a->allows_pickup, 'seller_delivery' => $a->allows_seller_delivery],
            'images' => $images->map(fn (AuctionImage $i) => $this->image($i))->values()->all(),
        ];
        if ($detail) {
            $out['description'] = Translations::present($a->description);
            $out['anti_sniping'] = ['window_seconds' => $a->snipe_window_seconds, 'extension_seconds' => $a->snipe_extension_seconds,
                'max_extensions' => $a->max_extensions];
            // Vehicle, property or handicraft details; the VIN only for the seller and moderators.
            $out['details'] = $this->verticals->present('auction', [$a->id], private: $isSeller || $moderator)[$a->id] ?? null;
        }
        if ($viewerId !== null) {
            $out['viewer'] = [
                'is_seller' => $isSeller,
                'is_leading' => $leader !== null && (int) $leader === $viewerId,
                // Has bid here at all: with is_leading false, the viewer has been outbid.
                'has_bid' => DB::table('auction_bids')->where('bidder_id', $viewerId)->where('auction_id', $a->id)->exists(),
                'watching' => DB::table('auction_watchlists')->where('user_id', $viewerId)->where('auction_id', $a->id)->exists(),
            ];
        }
        if ($isSeller) {
            $out['reserve']['amount'] = MoneyPresenter::present($a->reserve_price_amount, $a->currency);
            $out['rejection_reason'] = $a->rejection_reason;
            $out['submitted_at'] = self::iso($a->submitted_at);
        }

        return $out;
    }

    /** Bid history, newest first, bidders masked per auction. */
    public function bids(Auction $a, ?int $viewerId, bool $moderator = false): array
    {
        $rows = DB::table('auction_bids')->where('auction_id', $a->id)->orderBy('id')->get();
        $alias = [];
        foreach ($rows as $b) {
            $alias[$b->bidder_id] ??= count($alias) + 1;
        }

        return $rows->reverse()->values()->map(function ($b) use ($alias, $viewerId, $moderator, $a) {
            $out = [
                'uuid' => $b->uuid, 'bidder' => 'Bidder '.$alias[$b->bidder_id], 'is_you' => $viewerId !== null && (int) $b->bidder_id === $viewerId,
                'amount' => MoneyPresenter::present((int) $b->amount, $a->currency), 'placed_at' => self::iso($b->created_at),
            ];
            if ($moderator) {
                $out['bidder_uuid'] = $this->users->find((int) $b->bidder_id)?->uuid;
                $out['flags'] = self::pgArray($b->flags);
            }

            return $out;
        })->all();
    }

    public function bid(object $b, string $currency): array
    {
        return ['uuid' => $b->uuid, 'amount' => MoneyPresenter::present((int) $b->amount, $currency), 'placed_at' => self::iso($b->created_at)];
    }

    public function transaction(AuctionTransaction $t, int $viewerId, bool $moderator = false): array
    {
        $role = $viewerId === (int) $t->buyer_id ? 'buyer' : ($viewerId === (int) $t->seller_id ? 'seller' : null);
        $other = $role === 'buyer' ? (int) $t->seller_id : ($role === 'seller' ? (int) $t->buyer_id : null);
        $a = $t->auction;
        $d = $t->dispute;
        $out = [
            'uuid' => $t->uuid, 'role' => $role, 'status' => $t->status,
            'auction' => ['uuid' => $a->uuid, 'number' => $a->number, 'title' => Translations::present($a->title),
                'image' => ($i = $a->images->first()) ? $this->image($i) : null,
                'fulfillment' => ['pickup' => $a->allows_pickup, 'seller_delivery' => $a->allows_seller_delivery]],
            'price' => MoneyPresenter::present($t->hammer_amount, $t->currency),
            'payment' => 'cash_at_handover',
            'payment_due_at' => self::iso($t->payment_due_at), 'fulfillment_method' => $t->fulfillment_method,
            'handed_over_at' => self::iso($t->handed_over_at), 'completed_at' => self::iso($t->completed_at),
            // Contact details only for the two parties (AUCTION_ENGINE.md §6).
            'counterparty' => $other !== null ? $this->contact($other, $role === 'buyer' ? 'seller' : 'buyer') : null,
            'dispute' => $d ? ['uuid' => $d->uuid, 'status' => $d->status, 'reason' => $d->reason_code, 'description' => $d->description,
                'resolution' => $d->resolution, 'resolved_at' => self::iso($d->resolved_at)] : null,
            'created_at' => self::iso($t->created_at),
        ];
        if ($role === 'seller' || $moderator) {
            $out['commission'] = ['bps' => $t->commission_bps_snapshot, 'amount' => MoneyPresenter::present($t->commission_amount, $t->currency)];
        }
        if ($moderator) {
            $out['buyer'] = $this->contact((int) $t->buyer_id, 'buyer');
            $out['seller'] = $this->contact((int) $t->seller_id, 'seller');
        }

        return $out;
    }

    public function profile(SellerProfile $p, bool $own = false): array
    {
        $out = [
            'uuid' => $p->uuid, 'display_name' => $p->display_name, 'bio' => $p->bio,
            'province' => $this->geo->provinceById((int) $p->province_id)?->toPublicArray(),
            'member_since' => self::iso($p->created_at),
        ];
        if ($own) {
            $out['status'] = $p->status;
            $out['suspended_reason'] = $p->suspended_reason;
        }

        return $out;
    }

    public function image(AuctionImage $i): array
    {
        return ['uuid' => $i->uuid, 'width' => $i->width, 'height' => $i->height, 'sort' => $i->sort, 'urls' => ImageProcessor::urls($i->disk, $i->variants)];
    }

    /** @return list<string> */
    public static function pgArray(?string $v): array
    {
        $v = trim((string) $v, '{}');

        return $v === '' ? [] : explode(',', $v);
    }

    private function contact(int $userId, string $role): ?array
    {
        $u = $this->users->find($userId);
        $p = $role === 'seller' ? $this->sellerProfile($userId) : null;

        return $u ? ['name' => $p?->display_name ?? $u->name, 'phone' => $u->phone] : null;
    }

    private function seller(int $userId): ?array
    {
        $p = $this->sellerProfile($userId);

        return $p ? ['uuid' => $p->uuid, 'display_name' => $p->display_name] : null;
    }

    private function sellerProfile(int $userId): ?SellerProfile
    {
        return $this->sellers[$userId] ??= SellerProfile::query()->where('user_id', $userId)->first();
    }

    private function category(int $id): ?array
    {
        if (! array_key_exists($id, $this->categories)) {
            $c = $this->catalog->categorySummary($id);
            $this->categories[$id] = $c ? ['uuid' => $c['uuid'], 'slug' => $c['slug'], 'name' => Translations::present($c['name']), 'vertical' => $c['vertical']] : null;
        }

        return $this->categories[$id];
    }
}
