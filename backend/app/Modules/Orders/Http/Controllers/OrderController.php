<?php

namespace App\Modules\Orders\Http\Controllers;

use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\VendorOrder;
use App\Modules\Orders\Services\OrderPlacer;
use App\Modules\Orders\Services\OrderPresenter;
use App\Modules\Orders\Services\OrderTransitions;
use App\Modules\Shared\Errors\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Customer orders. A customer only ever sees their own orders (others → 404). */
final class OrderController extends Controller
{
    public const CANCEL_REASONS = ['changed_mind', 'ordered_by_mistake', 'found_cheaper', 'delivery_too_slow', 'other'];

    public function __construct(
        private readonly OrderPlacer $placer,
        private readonly OrderPresenter $presenter,
        private readonly OrderTransitions $transitions,
    ) {}

    /** Place an order from a quote. Requires `Idempotency-Key`; replays return the first response. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'quote_id' => ['required', 'uuid'],
            'payment_method' => ['required', 'string', 'max:20'],
            'note' => ['sometimes', 'nullable', 'string', 'max:500'],
            'stars_to_redeem' => ['sometimes', 'integer', 'min:0'],
        ]);
        if (($data['stars_to_redeem'] ?? 0) > 0) {
            throw ProblemException::make(422, 'STARS_NOT_AVAILABLE');
        }
        $order = $this->placer->place(
            $this->userId($request), $data['quote_id'], $data['payment_method'], $data['note'] ?? null,
            (string) $request->header('Idempotency-Key'),
        );

        return response()->json(['data' => $this->presenter->customerOrder($order->refresh())], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['sometimes', Rule::in(['in_progress', 'partially_completed', 'completed', 'cancelled'])],
            'limit' => ['sometimes', 'integer', 'between:1,50'],
            'cursor' => ['sometimes', 'string', 'max:500'],
        ]);
        $page = Order::query()->where('user_id', $this->userId($request))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->orderByDesc('id')->cursorPaginate((int) $request->input('limit', 20));

        return response()->json([
            'data' => $this->presenter->customerList($page->items()),
            'meta' => ['next_cursor' => $page->nextCursor()?->encode()],
        ]);
    }

    public function show(Request $request, string $order): JsonResponse
    {
        return response()->json(['data' => $this->presenter->customerOrder($this->own($request, $order))]);
    }

    /** Cancel one store's part of the order while the store has not accepted it yet. */
    public function cancel(Request $request, string $order, string $vendorOrder): JsonResponse
    {
        $data = $request->validate([
            'reason_code' => ['required', Rule::in(self::CANCEL_REASONS)],
            'reason' => ['sometimes', 'nullable', 'string', 'max:500'],
        ]);
        $o = $this->own($request, $order);
        $this->transitions->cancelByCustomer($this->part($o, $vendorOrder), $this->userId($request), $data['reason_code'], $data['reason'] ?? null);

        return response()->json(['data' => $this->presenter->customerOrder($o->refresh())]);
    }

    /** Ask to return a delivered / picked-up order within the return window. */
    public function requestReturn(Request $request, string $order, string $vendorOrder): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        $o = $this->own($request, $order);
        $this->transitions->requestReturn($this->part($o, $vendorOrder), $this->userId($request), $data['reason']);

        return response()->json(['data' => $this->presenter->customerOrder($o->refresh())]);
    }

    private function own(Request $request, string $uuid): Order
    {
        return Order::query()->where('user_id', $this->userId($request))->where('uuid', Str::isUuid($uuid) ? $uuid : null)->first()
            ?? throw ProblemException::make(404, 'NOT_FOUND');
    }

    private function part(Order $o, string $uuid): VendorOrder
    {
        return VendorOrder::query()->where('order_id', $o->id)->where('uuid', Str::isUuid($uuid) ? $uuid : null)->first()
            ?? throw ProblemException::make(404, 'NOT_FOUND');
    }

    private function userId(Request $request): int
    {
        return (int) $request->user()->getAuthIdentifier();
    }
}
