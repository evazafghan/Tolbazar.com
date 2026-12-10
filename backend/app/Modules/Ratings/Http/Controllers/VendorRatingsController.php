<?php

namespace App\Modules\Ratings\Http\Controllers;

use App\Modules\Ratings\Services\RatingPresenter;
use App\Modules\Ratings\Services\RatingService;
use App\Modules\Vendor\Contracts\VendorTenancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** A business's store ratings and its replies. Scoped to the business: another business's rating is 404. */
final class VendorRatingsController
{
    public function __construct(
        private readonly VendorTenancy $tenancy,
        private readonly RatingService $ratings,
        private readonly RatingPresenter $present,
    ) {}

    public function index(Request $request, string $business): JsonResponse
    {
        $b = $this->tenancy->business($request, $business, 'ratings.view');
        $data = $request->validate(['cursor' => ['sometimes', 'uuid'], 'store' => ['sometimes', 'uuid']]);
        $q = DB::table('ratings')->where('subject_type', 'store')->where('business_id', $b->id)->where('status', '<>', 'removed');
        if (isset($data['store'])) {
            $q->where('subject_id', $this->tenancy->store($b, $data['store'])->id);
        }
        $per = (int) config('tolbazar.ratings.page_size');
        $before = isset($data['cursor']) ? (clone $q)->where('uuid', $data['cursor'])->value('id') : null;
        $rows = $q->when($before, fn ($q) => $q->where('id', '<', $before))->orderByDesc('id')->limit($per + 1)->get();
        $more = $rows->count() > $per;
        $rows = $rows->take($per);

        return response()->json([
            'data' => $this->present->many($rows, 'vendor'),
            'meta' => ['next_cursor' => $more ? $rows->last()->uuid : null],
        ]);
    }

    public function respond(Request $request, string $business, string $rating): JsonResponse
    {
        $b = $this->tenancy->business($request, $business, 'ratings.respond');
        $data = $request->validate(['body' => ['required', 'string', 'max:1000']]);
        $row = $this->ratings->respond($b->id, (int) $request->user()->getAuthIdentifier(), $rating, $data['body']);

        return response()->json(['data' => $this->present->one($row, 'vendor')], 201);
    }
}
