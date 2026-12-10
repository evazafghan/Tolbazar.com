<?php

namespace App\Modules\Ratings\Http\Controllers;

use App\Modules\Delivery\Contracts\DriverRatings;
use App\Modules\Ratings\Services\RatingPresenter;
use App\Modules\Ratings\Services\RatingService;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Support\Translations;
use App\Modules\Vendor\Contracts\VendorTenancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Customers rate stores and drivers; anyone reads a store's ratings (RATING_SYSTEM.md §A8). */
final class RatingsController
{
    public function __construct(
        private readonly RatingService $ratings,
        private readonly RatingPresenter $present,
        private readonly VendorTenancy $tenancy,
    ) {}

    public function opportunities(Request $request): JsonResponse
    {
        $list = $this->ratings->opportunities((int) $request->user()->getAuthIdentifier());
        $stores = $this->tenancy->storesByIds(array_values(array_unique(array_map(fn ($o) => $o['order']->storeId, $list))));

        return response()->json(['data' => array_map(function ($o) use ($stores) {
            $s = $stores[$o['order']->storeId] ?? null;

            return [
                'subject' => $o['subject'],
                'vendor_order' => ['uuid' => $o['order']->uuid, 'number' => $o['order']->number],
                'store' => $s ? ['uuid' => $s->uuid, 'slug' => $s->slug, 'name' => Translations::resolve($s->name)] : null,
                // Only the courier's first name, as on the tracking screen.
                'driver' => $o['subject'] === 'driver' ? ['name' => self::firstName($o['delivery']->name)] : null,
                'rate_by' => $o['rate_by']->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z'),
            ];
        }, $list)]);
    }

    public function mine(Request $request): JsonResponse
    {
        $data = $request->validate(['cursor' => ['sometimes', 'uuid']]);
        $userId = (int) $request->user()->getAuthIdentifier();

        return $this->page(DB::table('ratings')->where('rater_id', $userId), $data['cursor'] ?? null, 'owner');
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules(true));
        $rating = $this->ratings->rate(
            (int) $request->user()->getAuthIdentifier(), $data['vendor_order'], $data['subject'], (int) $data['overall'],
            array_map('intval', $data['scores'] ?? []), $data['comment'] ?? null,
        );

        return response()->json(['data' => $this->present->one($rating, 'owner')], 201);
    }

    public function update(Request $request, string $rating): JsonResponse
    {
        $data = $request->validate($this->rules(false));
        $row = $this->ratings->edit(
            (int) $request->user()->getAuthIdentifier(), $rating,
            isset($data['overall']) ? (int) $data['overall'] : null,
            array_key_exists('scores', $data) ? array_map('intval', $data['scores'] ?? []) : null,
            $request->exists('comment'), $data['comment'] ?? null,
        );

        return response()->json(['data' => $this->present->one($row, 'owner')]);
    }

    public function report(Request $request, string $rating): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'in:spam,abusive,personal_info,fake,other'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $this->ratings->report((int) $request->user()->getAuthIdentifier(), $rating, $data['reason'], $data['note'] ?? null);

        return response()->json(['data' => ['reported' => true]], 201);
    }

    /** Public: a store's summary and published ratings, newest first. */
    public function forStore(Request $request, string $slug): JsonResponse
    {
        $data = $request->validate(['cursor' => ['sometimes', 'uuid']]);
        $store = $this->tenancy->publicStoreBySlug($slug) ?? throw ProblemException::make(404, 'NOT_FOUND');
        $q = DB::table('ratings')->where('subject_type', 'store')->where('subject_id', $store->id)->where('status', 'published');

        return $this->page($q, $data['cursor'] ?? null, 'public', ['summary' => $this->present->summary(['store'], $store->id)]);
    }

    /** A TolBazar driver's own summary (no individual comments or names). */
    public function driverSummary(Request $request, DriverRatings $drivers): JsonResponse
    {
        $id = $drivers->platformDriverIdForUser((int) $request->user()->getAuthIdentifier())
            ?? throw ProblemException::make(404, 'NOT_FOUND');

        return response()->json(['data' => $this->present->summary(['driver'], $id)]);
    }

    private function page($query, ?string $cursor, string $view, array $meta = []): JsonResponse
    {
        $per = (int) config('tolbazar.ratings.page_size');
        $before = $cursor ? (clone $query)->where('uuid', $cursor)->value('id') : null;
        $rows = $query->when($before, fn ($q) => $q->where('id', '<', $before))->orderByDesc('id')->limit($per + 1)->get();
        $more = $rows->count() > $per;
        $rows = $rows->take($per);

        return response()->json([
            'data' => $this->present->many($rows, $view),
            'meta' => ['next_cursor' => $more ? $rows->last()->uuid : null] + $meta,
        ]);
    }

    private function rules(bool $create): array
    {
        $req = $create ? 'required' : 'sometimes';

        return [
            'vendor_order' => [$create ? 'required' : 'prohibited', 'uuid'],
            'subject' => [$create ? 'required' : 'prohibited', 'in:store,driver'],
            'overall' => [$req, 'integer', 'between:1,5'],
            'scores' => ['sometimes', 'nullable', 'array', 'max:10'],
            'scores.*' => ['integer', 'between:1,5'],
            'comment' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }

    private static function firstName(?string $name): ?string
    {
        $parts = preg_split('/\s+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);

        return $parts[0] ?? null;
    }
}
