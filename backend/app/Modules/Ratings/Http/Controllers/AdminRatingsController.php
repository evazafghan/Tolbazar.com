<?php

namespace App\Modules\Ratings\Http\Controllers;

use App\Modules\Ratings\Services\RatingPresenter;
use App\Modules\Ratings\Services\RatingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Rating moderation (permission ratings.moderate). Every action is logged with its reason. */
final class AdminRatingsController
{
    public function __construct(private readonly RatingService $ratings, private readonly RatingPresenter $present) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', 'in:published,pending_moderation,hidden,removed'],
            'reported' => ['sometimes', 'boolean'],
            'cursor' => ['sometimes', 'uuid'],
        ]);
        $q = DB::table('ratings')
            ->when(isset($data['status']), fn ($q) => $q->where('status', $data['status']))
            ->when($request->boolean('reported'), fn ($q) => $q->whereExists(fn ($e) => $e->from('rating_reports')
                ->whereColumn('rating_reports.rating_id', 'ratings.id')->where('rating_reports.status', 'open')));
        $per = (int) config('tolbazar.ratings.page_size');
        $before = isset($data['cursor']) ? DB::table('ratings')->where('uuid', $data['cursor'])->value('id') : null;
        $rows = $q->when($before, fn ($q) => $q->where('id', '<', $before))->orderByDesc('id')->limit($per + 1)->get();
        $more = $rows->count() > $per;
        $rows = $rows->take($per);

        return response()->json([
            'data' => $this->present->many($rows, 'admin'),
            'meta' => ['next_cursor' => $more ? $rows->last()->uuid : null],
        ]);
    }

    public function moderate(Request $request, string $rating, string $action): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $row = $this->ratings->moderate((int) $request->user()->getAuthIdentifier(), $rating, $action, $data['reason']);

        return response()->json(['data' => $this->present->one($row, 'admin')]);
    }

    public function reports(Request $request, string $rating, string $outcome): JsonResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $n = $this->ratings->closeReports((int) $request->user()->getAuthIdentifier(), $rating,
            $outcome === 'resolve' ? 'resolved' : 'dismissed', $data['reason'] ?? null);

        return response()->json(['data' => ['closed' => $n]]);
    }
}
