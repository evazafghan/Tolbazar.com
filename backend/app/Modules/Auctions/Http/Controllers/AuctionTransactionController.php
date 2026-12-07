<?php

namespace App\Modules\Auctions\Http\Controllers;

use App\Modules\Auctions\Models\AuctionTransaction;
use App\Modules\Auctions\Services\AuctionPresenter;
use App\Modules\Auctions\Services\TransactionFlow;
use App\Modules\Shared\Errors\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Won and sold auctions for the buyer and the seller (AUCTION_ENGINE.md §4). Anyone else: 404. */
final class AuctionTransactionController
{
    public function __construct(private readonly TransactionFlow $flow, private readonly AuctionPresenter $present) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['role' => ['sometimes', Rule::in(['buyer', 'seller'])]]);
        $me = $this->me($request);
        $rows = AuctionTransaction::query()
            ->when(($data['role'] ?? null) === 'buyer', fn ($q) => $q->where('buyer_id', $me))
            ->when(($data['role'] ?? null) === 'seller', fn ($q) => $q->where('seller_id', $me))
            ->when(! isset($data['role']), fn ($q) => $q->where(fn ($w) => $w->where('buyer_id', $me)->orWhere('seller_id', $me)))
            ->with(['auction.images', 'dispute'])->orderByDesc('id')->limit(100)->get();

        return response()->json(['data' => $rows->map(fn ($t) => $this->present->transaction($t, $me))->all()]);
    }

    public function show(Request $request, string $transaction): JsonResponse
    {
        return $this->json($this->mine($request, $transaction), $request);
    }

    public function handedOver(Request $request, string $transaction): JsonResponse
    {
        $data = $request->validate(['method' => ['required', Rule::in(['pickup', 'seller_delivery'])]]);

        return $this->json($this->flow->handedOver($this->mine($request, $transaction), $this->me($request), $data['method']), $request);
    }

    public function confirmReceived(Request $request, string $transaction): JsonResponse
    {
        return $this->json($this->flow->confirmReceived($this->mine($request, $transaction), $this->me($request)), $request);
    }

    public function noShow(Request $request, string $transaction): JsonResponse
    {
        return $this->json($this->flow->reportNoShow($this->mine($request, $transaction), $this->me($request)), $request);
    }

    public function dispute(Request $request, string $transaction): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', Rule::in(['not_received', 'not_as_described', 'damaged', 'other'])],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        return $this->json($this->flow->openDispute($this->mine($request, $transaction), $this->me($request), $data['reason'], $data['description']), $request);
    }

    private function json(AuctionTransaction $t, Request $request): JsonResponse
    {
        return response()->json(['data' => $this->present->transaction($t->load(['auction.images', 'dispute']), $this->me($request))]);
    }

    private function mine(Request $request, string $uuid): AuctionTransaction
    {
        $me = $this->me($request);

        return (Str::isUuid($uuid) ? AuctionTransaction::query()->where('uuid', $uuid)
            ->where(fn ($w) => $w->where('buyer_id', $me)->orWhere('seller_id', $me))->first() : null)
            ?? throw ProblemException::make(404, 'NOT_FOUND');
    }

    private function me(Request $request): int
    {
        return (int) $request->user()->getAuthIdentifier();
    }
}
