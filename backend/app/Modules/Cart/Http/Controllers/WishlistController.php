<?php

namespace App\Modules\Cart\Http\Controllers;

use App\Modules\Search\Contracts\OfferListings;
use App\Modules\Shared\Errors\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Saved offers of the signed-in customer. Items no longer for sale stay listed as unavailable. */
final class WishlistController
{
    private const MAX = 500;

    public function __construct(private readonly OfferListings $offers) {}

    public function index(Request $request): JsonResponse
    {
        $rows = DB::table('wishlists')->where('user_id', $request->user()->getAuthIdentifier())->orderByDesc('created_at')->get();
        $offers = $this->offers->byIds($rows->pluck('store_product_id')->map(fn ($v) => (int) $v)->all());
        $data = [];
        foreach ($rows as $r) {
            if ($o = $offers[$r->store_product_id] ?? null) {
                $data[] = ['offer_uuid' => $o->offerUuid, 'available' => $o->visible, 'listing' => $o->listing,
                    'saved_at' => Carbon::parse($r->created_at)->toIso8601ZuluString()];
            }
        }

        return response()->json(['data' => $data]);
    }

    public function store(Request $request, string $offer): JsonResponse
    {
        $o = $this->offers->byUuids([$offer])[$offer] ?? null;
        if ($o === null || ! $o->visible) {
            throw ProblemException::make(404, 'NOT_FOUND');
        }
        $userId = $request->user()->getAuthIdentifier();
        if (DB::table('wishlists')->where('user_id', $userId)->count() >= self::MAX) {
            throw ProblemException::make(422, 'WISHLIST_FULL', ['max' => self::MAX]);
        }
        DB::table('wishlists')->insertOrIgnore(['user_id' => $userId, 'store_product_id' => $o->offerId, 'created_at' => now()]);

        return response()->json(null, 204);
    }

    public function destroy(Request $request, string $offer): JsonResponse
    {
        if ($o = $this->offers->byUuids([$offer])[$offer] ?? null) {
            DB::table('wishlists')->where('user_id', $request->user()->getAuthIdentifier())->where('store_product_id', $o->offerId)->delete();
        }

        return response()->json(null, 204);
    }
}
