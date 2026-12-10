<?php

namespace App\Modules\Auctions\Http\Controllers;

use App\Modules\Auctions\Models\Auction;
use App\Modules\Auctions\Models\SellerProfile;
use App\Modules\Auctions\Services\AuctionPresenter;
use App\Modules\Auctions\Services\BidPlacer;
use App\Modules\Catalog\Contracts\ProductCatalog;
use App\Modules\Geography\Contracts\GeoDirectory;
use App\Modules\Identity\Contracts\AccountSignals;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Support\MoneyPresenter;
use App\Modules\Verticals\Contracts\VerticalDetails;
use App\Modules\Verticals\Contracts\VerticalFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Public auction browsing, bidding and watchlists (AUCTION_ENGINE.md §3). Drafts, auctions in
 * review and rejected ones are not public (404). A signed-in customer also sees whether they lead
 * and whether they watch the auction.
 */
final class AuctionController
{
    public const PUBLIC = ['scheduled', 'live', 'won', 'unsold', 'cancelled'];

    public function __construct(
        private readonly AuctionPresenter $present,
        private readonly BidPlacer $bids,
        private readonly ProductCatalog $catalog,
        private readonly GeoDirectory $geo,
        private readonly UserDirectory $users,
        private readonly AccountSignals $signals,
        private readonly VerticalDetails $verticals,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', Rule::in(['live', 'scheduled', 'ended'])],
            'category' => ['sometimes', 'string', 'max:60'],
            'province' => ['sometimes', 'string', 'max:10'],
            'seller' => ['sometimes', 'uuid'],
            'q' => ['sometimes', 'string', 'min:2', 'max:80'],
            // Vehicle and property filters (RATING_SYSTEM.md Part B): vertical, make, year_min, …
            ...VerticalFilter::rules(),
            'sort' => ['sometimes', Rule::in(['ending_soon', 'newest', 'price_asc', 'price_desc', 'most_bids'])],
            'page' => ['sometimes', 'integer', 'min:1', 'max:500'],
        ]);
        $status = $data['status'] ?? 'live';
        $q = Auction::query()->with('images')
            ->whereIn('status', $status === 'ended' ? ['won', 'unsold'] : [$status]);
        $verticalIds = $this->verticals->matching('auction', VerticalFilter::from($data));
        if ($verticalIds !== null) {
            $q->whereIn('id', $verticalIds);
        }
        if (isset($data['category'])) {
            $id = $this->catalog->activeCategoryIdBySlug($data['category']);
            $q->whereIn('category_id', $id ? $this->catalog->categoryWithDescendants($id) : [0]);
        }
        if (isset($data['province'])) {
            $q->where('province_id', $this->geo->provinceByCode($data['province'])?->id ?? 0);
        }
        if (isset($data['seller'])) {
            $q->where('seller_id', SellerProfile::query()->where('uuid', $data['seller'])->value('user_id') ?? 0);
        }
        if (isset($data['q'])) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $data['q']).'%';
            $q->where(fn ($w) => $w->whereRaw("title->>'ps' ILIKE ?", [$like])->orWhereRaw("title->>'fa' ILIKE ?", [$like])->orWhereRaw("title->>'en' ILIKE ?", [$like]));
        }
        match ($data['sort'] ?? ($status === 'live' ? 'ending_soon' : 'newest')) {
            'ending_soon' => $q->orderBy('ends_at'),
            'newest' => $q->orderByDesc('id'),
            'price_asc' => $q->orderByRaw('coalesce(current_price_amount, starting_price_amount)'),
            'price_desc' => $q->orderByRaw('coalesce(current_price_amount, starting_price_amount) DESC'),
            'most_bids' => $q->orderByDesc('bid_count'),
        };
        $page = $q->orderBy('id')->paginate(24, page: $data['page'] ?? 1);
        $viewer = $this->viewer($request);

        return response()->json([
            'data' => collect($page->items())->map(fn (Auction $a) => $this->present->auction($a, $viewer))->all(),
            'meta' => ['page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total(), 'last_page' => $page->lastPage()],
        ]);
    }

    public function show(Request $request, string $auction): JsonResponse
    {
        return response()->json(['data' => $this->present->auction($this->public($auction), $this->viewer($request), detail: true)]);
    }

    public function bidHistory(Request $request, string $auction): JsonResponse
    {
        return response()->json(['data' => $this->present->bids($this->public($auction), $this->viewer($request))]);
    }

    public function seller(string $seller): JsonResponse
    {
        $p = (Str::isUuid($seller) ? SellerProfile::query()->where('uuid', $seller)->first() : null) ?? throw ProblemException::make(404, 'NOT_FOUND');
        $stats = DB::selectOne("SELECT count(*) FILTER (WHERE a.status = 'live') AS live,
                                       count(t.id) FILTER (WHERE t.status = 'completed') AS sold
                                  FROM auctions a LEFT JOIN auction_transactions t ON t.auction_id = a.id WHERE a.seller_id = ?", [$p->user_id]);

        return response()->json(['data' => $this->present->profile($p) + ['live_auctions' => (int) $stats->live, 'completed_sales' => (int) $stats->sold]]);
    }

    /** Place a bid (Idempotency-Key required). */
    public function bid(Request $request, string $auction): JsonResponse
    {
        $data = $request->validate(['amount' => ['required', 'integer', 'min:1', 'max:100000000000']]);
        $bidder = $this->users->find((int) $request->user()->getAuthIdentifier()) ?? throw ProblemException::make(401, 'UNAUTHENTICATED');
        $r = $this->bids->place($auction, $bidder, (int) $data['amount'], (string) $request->header('Idempotency-Key'), $this->signals->currentSession($request));
        $a = Auction::query()->with('images')->findOrFail($r['auction']->id);

        return response()->json([
            'data' => ['bid' => $this->present->bid($r['bid'], $a->currency), 'auction' => $this->present->auction($a, $bidder->id, detail: true)],
        ], $r['replayed'] ? 200 : 201);
    }

    public function watchlist(Request $request): JsonResponse
    {
        $me = (int) $request->user()->getAuthIdentifier();
        $rows = Auction::query()->join('auction_watchlists as w', 'w.auction_id', '=', 'auctions.id')->where('w.user_id', $me)
            ->whereIn('auctions.status', self::PUBLIC)->orderByDesc('w.created_at')->select('auctions.*')->with('images')->limit(200)->get();

        return response()->json(['data' => $rows->map(fn (Auction $a) => $this->present->auction($a, $me))->all()]);
    }

    public function watch(Request $request, string $auction): JsonResponse
    {
        $a = $this->public($auction);
        DB::table('auction_watchlists')->insertOrIgnore(['user_id' => $request->user()->getAuthIdentifier(), 'auction_id' => $a->id]);

        return response()->json(null, 204);
    }

    public function unwatch(Request $request, string $auction): JsonResponse
    {
        $a = $this->public($auction);
        DB::table('auction_watchlists')->where('user_id', $request->user()->getAuthIdentifier())->where('auction_id', $a->id)->delete();

        return response()->json(null, 204);
    }

    /** The caller's bids: one row per auction they bid on, with whether they lead. */
    public function myBids(Request $request): JsonResponse
    {
        $me = (int) $request->user()->getAuthIdentifier();
        $ids = DB::table('auction_bids')->where('bidder_id', $me)->groupBy('auction_id')->orderByRaw('max(id) DESC')->limit(100)->pluck('auction_id');
        $rows = Auction::query()->whereIn('id', $ids)->with('images')->get()->sortBy(fn ($a) => $ids->search($a->id));

        return response()->json(['data' => $rows->values()->map(fn (Auction $a) => $this->present->auction($a, $me) + [
            'my_highest_bid' => MoneyPresenter::present((int) DB::table('auction_bids')->where('auction_id', $a->id)->where('bidder_id', $me)->max('amount'), $a->currency),
        ])->all()]);
    }

    private function public(string $uuid): Auction
    {
        return (Str::isUuid($uuid) ? Auction::query()->where('uuid', $uuid)->whereIn('status', self::PUBLIC)->with('images')->first() : null)
            ?? throw ProblemException::make(404, 'NOT_FOUND');
    }

    /** A signed-in customer on a public route (token optional). */
    private function viewer(Request $request): ?int
    {
        $u = $request->user('sanctum');

        return $u !== null && $u->tokenCan('customer:*') ? (int) $u->getAuthIdentifier() : null;
    }
}
