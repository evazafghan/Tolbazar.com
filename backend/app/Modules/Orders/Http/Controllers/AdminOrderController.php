<?php

namespace App\Modules\Orders\Http\Controllers;

use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Identity\Contracts\UserSummary;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\OrderPresenter;
use App\Modules\Shared\Errors\ProblemException;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Orders for staff (permission orders.view; ADMIN_DASHBOARD.md §3). Read only. */
final class AdminOrderController
{
    public function __construct(
        private readonly OrderPresenter $presenter,
        private readonly UserDirectory $users,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['sometimes', 'nullable', 'string', 'max:40'],
            'customer' => ['sometimes', 'uuid'],
            'status' => ['sometimes', Rule::in(['pending_payment', 'in_progress', 'partially_completed', 'completed', 'cancelled'])],
            'from' => ['sometimes', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'date_format:Y-m-d'],
            'limit' => ['sometimes', 'integer', 'between:1,100'],
            'cursor' => ['sometimes', 'string', 'max:500'],
        ]);
        $tz = (string) config('tolbazar.display_timezone', 'Asia/Kabul');
        $q = Order::query();

        $userId = null;
        if (isset($data['customer'])) {
            $userId = $this->users->findByUuid($data['customer'])?->id ?? 0;
        }
        $term = trim((string) ($data['q'] ?? ''));
        if ($term !== '') {
            if (preg_match('/^TB-[0-9]{6}-[0-9A-Z]{6}(-[0-9]{1,2})?$/i', $term)) {
                $q->where('number', strtoupper(substr($term, 0, 16)));
            } else {
                // A phone number: the customer's orders.
                $userId = $this->users->findByPhone($term)?->id ?? 0;
            }
        }
        $q->when($userId !== null, fn ($q) => $q->where('user_id', $userId))
            ->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($data['from'] ?? null, fn ($q, $d) => $q->where('placed_at', '>=', CarbonImmutable::parse($d, $tz)->startOfDay()))
            ->when($data['to'] ?? null, fn ($q, $d) => $q->where('placed_at', '<', CarbonImmutable::parse($d, $tz)->addDay()->startOfDay()));

        $page = $q->orderByDesc('id')->cursorPaginate((int) ($data['limit'] ?? 25));
        $customers = array_map(fn (UserSummary $u) => $u->toPublicArray(),
            $this->users->findMany(collect($page->items())->pluck('user_id')->map(fn ($v) => (int) $v)->all()));

        return response()->json([
            'data' => $this->presenter->adminList($page->items(), $customers),
            'meta' => ['next_cursor' => $page->nextCursor()?->encode()],
        ]);
    }

    public function show(string $order): JsonResponse
    {
        $o = Str::isUuid($order) ? Order::query()->where('uuid', $order)->first() : null;
        if ($o === null) {
            throw ProblemException::make(404, 'NOT_FOUND');
        }

        return response()->json(['data' => $this->presenter->adminOrder($o, $this->users->find((int) $o->user_id)?->toPublicArray())]);
    }
}
