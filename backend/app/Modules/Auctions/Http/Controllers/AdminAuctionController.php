<?php

namespace App\Modules\Auctions\Http\Controllers;

use App\Modules\Auctions\Models\Auction;
use App\Modules\Auctions\Models\AuctionTransaction;
use App\Modules\Auctions\Models\SellerProfile;
use App\Modules\Auctions\Services\AuctionPresenter;
use App\Modules\Auctions\Services\AuctionWorkflow;
use App\Modules\Auctions\Services\TransactionFlow;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Support\MoneyPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Moderation (permission auctions.moderate): review queue, cancellations, sellers, disputes, flagged bids. */
final class AdminAuctionController
{
    public function __construct(
        private readonly AuctionWorkflow $workflow,
        private readonly TransactionFlow $flow,
        private readonly AuctionPresenter $present,
        private readonly UserDirectory $users,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['status' => ['sometimes', Rule::in(['draft', 'pending_review', 'scheduled', 'live', 'won', 'unsold', 'cancelled', 'rejected'])]]);
        $rows = Auction::query()->where('status', $data['status'] ?? 'pending_review')->with('images')
            ->orderBy(($data['status'] ?? 'pending_review') === 'pending_review' ? 'submitted_at' : 'id')->limit(100)->get();

        return response()->json(['data' => $rows->map(fn (Auction $a) => $this->present->auction($a))->all()]);
    }

    public function show(string $auction): JsonResponse
    {
        $a = $this->find($auction);

        return response()->json(['data' => $this->present->auction($a, detail: true, moderator: true) + [
            'reserve_price' => MoneyPresenter::present($a->reserve_price_amount, $a->currency),
            'bids' => $this->present->bids($a, null, moderator: true),
        ]]);
    }

    public function approve(Request $request, string $auction): JsonResponse
    {
        return $this->auctionJson($this->workflow->approve($auction, $this->me($request)));
    }

    public function reject(Request $request, string $auction): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);

        return $this->auctionJson($this->workflow->reject($auction, $this->me($request), $data['reason']));
    }

    public function cancel(Request $request, string $auction): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);

        return $this->auctionJson($this->workflow->cancel($auction, $this->me($request), $data['reason'], byModerator: true));
    }

    public function suspendSeller(Request $request, string $seller): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        $p = $this->seller($seller);
        $p->forceFill(['status' => 'suspended', 'suspended_reason' => $data['reason'], 'suspended_by' => $this->me($request)])->save();
        Audit::record('auctions.seller_suspended', $p, after: ['reason' => $data['reason']]);

        return response()->json(['data' => $this->present->profile($p, own: true)]);
    }

    public function reinstateSeller(Request $request, string $seller): JsonResponse
    {
        $p = $this->seller($seller);
        $p->forceFill(['status' => 'active', 'suspended_reason' => null, 'suspended_by' => null])->save();
        Audit::record('auctions.seller_reinstated', $p);

        return response()->json(['data' => $this->present->profile($p, own: true)]);
    }

    public function disputes(Request $request): JsonResponse
    {
        $data = $request->validate(['status' => ['sometimes', Rule::in(['open', 'resolved_buyer', 'resolved_seller'])]]);
        $me = $this->me($request);
        $rows = AuctionTransaction::query()->whereHas('dispute', fn ($q) => $q->where('status', $data['status'] ?? 'open'))
            ->with(['auction.images', 'dispute'])->orderBy('id')->limit(100)->get();

        return response()->json(['data' => $rows->map(fn ($t) => $this->present->transaction($t, $me, moderator: true))->all()]);
    }

    public function resolveDispute(Request $request, string $transaction): JsonResponse
    {
        $data = $request->validate([
            'outcome' => ['required', Rule::in(['buyer', 'seller'])],
            'resolution' => ['required', 'string', 'min:5', 'max:2000'],
        ]);
        $t = (Str::isUuid($transaction) ? AuctionTransaction::query()->where('uuid', $transaction)->first() : null) ?? throw ProblemException::make(404, 'NOT_FOUND');
        $t = $this->flow->resolveDispute($t, $this->me($request), $data['outcome'], $data['resolution']);

        return response()->json(['data' => $this->present->transaction($t->load(['auction.images', 'dispute']), $this->me($request), moderator: true)]);
    }

    /** Bids with shill-bidding signals (AUCTION_ENGINE.md §3), newest first. */
    public function flaggedBids(): JsonResponse
    {
        $rows = DB::table('auction_bids as b')->join('auctions as a', 'a.id', '=', 'b.auction_id')->leftJoin('seller_profiles as sp', 'sp.user_id', '=', 'a.seller_id')
            ->whereRaw("b.flags <> '{}'")
            ->orderByDesc('b.id')->limit(200)->get(['b.uuid', 'b.amount', 'b.flags', 'b.bidder_id', 'b.created_at', 'a.uuid as auction_uuid', 'a.number', 'a.seller_id', 'a.currency',
                'sp.uuid as profile_uuid', 'sp.display_name as profile_name', 'sp.status as profile_status']);
        $users = $this->users->findMany($rows->flatMap(fn ($r) => [(int) $r->bidder_id, (int) $r->seller_id])->unique()->values()->all());

        return response()->json(['data' => $rows->map(fn ($r) => [
            'uuid' => $r->uuid, 'auction' => ['uuid' => $r->auction_uuid, 'number' => $r->number],
            'bidder_uuid' => $users[(int) $r->bidder_id]->uuid ?? null, 'seller_uuid' => $users[(int) $r->seller_id]->uuid ?? null,
            // The seller profile is what a moderator suspends (auction-sellers/{seller}).
            'seller_profile' => $r->profile_uuid ? ['uuid' => $r->profile_uuid, 'display_name' => $r->profile_name, 'status' => $r->profile_status] : null,
            'amount' => MoneyPresenter::present((int) $r->amount, $r->currency),
            'flags' => AuctionPresenter::pgArray($r->flags), 'placed_at' => AuctionPresenter::iso($r->created_at),
        ])->all()]);
    }

    private function auctionJson(Auction $a): JsonResponse
    {
        return response()->json(['data' => $this->present->auction($a->load('images'), detail: true, moderator: true)]);
    }

    private function find(string $uuid): Auction
    {
        return (Str::isUuid($uuid) ? Auction::query()->where('uuid', $uuid)->with('images')->first() : null) ?? throw ProblemException::make(404, 'NOT_FOUND');
    }

    private function seller(string $uuid): SellerProfile
    {
        return (Str::isUuid($uuid) ? SellerProfile::query()->where('uuid', $uuid)->first() : null) ?? throw ProblemException::make(404, 'NOT_FOUND');
    }

    private function me(Request $request): int
    {
        return (int) $request->user()->getAuthIdentifier();
    }
}
