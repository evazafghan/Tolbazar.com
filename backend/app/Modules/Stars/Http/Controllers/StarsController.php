<?php

namespace App\Modules\Stars\Http\Controllers;

use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Stars\Services\Redemptions;
use App\Modules\Stars\Services\StarsPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** A customer's Stars: balance, history, rewards, redemptions and coupons (STARS_ENGINE.md). */
final class StarsController
{
    public function __construct(private readonly StarsPresenter $present) {}

    public function wallet(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->getAuthIdentifier();
        $w = DB::table('customer_star_wallets')->where('user_id', $userId)->first();
        $expiring = DB::table('star_lots')->where('user_id', $userId)->where('remaining', '>', 0)->whereNotNull('expires_at')
            ->whereRaw('expires_at <= clock_timestamp() + make_interval(days => ?)', [(int) config('tolbazar.stars.expiring_soon_days')])
            ->selectRaw('COALESCE(SUM(remaining), 0) AS stars, MIN(expires_at) AS first_at')->first();

        return response()->json(['data' => $this->present->wallet($w, $expiring)]);
    }

    /** Newest first, a page at a time (cursor = the last uuid seen). */
    public function transactions(Request $request): JsonResponse
    {
        $data = $request->validate(['cursor' => ['sometimes', 'uuid']]);
        $userId = (int) $request->user()->getAuthIdentifier();
        $per = (int) config('tolbazar.stars.page_size');
        $before = isset($data['cursor'])
            ? DB::table('star_transactions')->where('uuid', $data['cursor'])->where('user_id', $userId)->value('id')
            : null;
        $rows = DB::table('star_transactions')->where('user_id', $userId)
            ->when($before, fn ($q) => $q->where('id', '<', $before))
            ->orderByDesc('id')->limit($per + 1)->get();
        $more = $rows->count() > $per;
        $rows = $rows->take($per);

        return response()->json([
            'data' => $rows->map(fn ($t) => $this->present->transaction($t))->values()->all(),
            'meta' => ['next_cursor' => $more ? $rows->last()->uuid : null],
        ]);
    }

    /** Public: the active reward catalogue. */
    public function rewards(): JsonResponse
    {
        $rows = DB::table('star_reward_items')->where('status', 'active')->orderBy('sort')->orderBy('cost_stars')->get();

        return response()->json(['data' => $rows->map(fn ($r) => $this->present->reward($r))->all()]);
    }

    public function redeem(Request $request, Redemptions $redemptions): JsonResponse
    {
        $data = $request->validate(['reward' => ['required', 'uuid']]);
        $key = (string) $request->header('Idempotency-Key');
        if ($key === '') {
            throw ProblemException::make(400, 'IDEMPOTENCY_KEY_REQUIRED');
        }
        $r = $redemptions->redeem((int) $request->user()->getAuthIdentifier(), $data['reward'], $key);
        $reward = DB::table('star_reward_items')->where('id', $r->reward_item_id)->first();
        $coupon = DB::table('coupons')->where('id', $r->coupon_id)->first();

        return response()->json(['data' => $this->present->redemption($r, $reward, $coupon)], 201);
    }

    /** The customer's coupons; `status=usable` for issued and not yet expired. */
    public function coupons(Request $request): JsonResponse
    {
        $data = $request->validate(['status' => ['sometimes', Rule::in(['usable', 'all'])]]);
        $rows = DB::table('coupons')->where('user_id', (int) $request->user()->getAuthIdentifier())
            ->when(($data['status'] ?? 'all') === 'usable', fn ($q) => $q->where('status', 'issued')->whereRaw('expires_at > clock_timestamp()'))
            ->orderByRaw("status = 'issued' DESC")->orderBy('expires_at')->limit(100)->get();

        return response()->json(['data' => $rows->map(fn ($c) => $this->present->coupon($c))->all()]);
    }
}
