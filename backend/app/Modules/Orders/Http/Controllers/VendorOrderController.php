<?php

namespace App\Modules\Orders\Http\Controllers;

use App\Modules\Orders\Models\VendorOrder;
use App\Modules\Orders\Services\OrderPresenter;
use App\Modules\Orders\Services\OrderTransitions;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Vendor\Contracts\TenantBusiness;
use App\Modules\Vendor\Contracts\VendorTenancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * A business's vendor orders. Every query is scoped to the caller's business: another
 * business's order (or a business the caller is not a member of) is 404.
 */
final class VendorOrderController extends Controller
{
    public const REJECT_REASONS = ['out_of_stock', 'store_closed', 'too_busy', 'cannot_deliver_to_address', 'price_error', 'other'];

    public const CANCEL_REASONS = ['out_of_stock', 'cannot_fulfil', 'customer_unreachable', 'customer_request', 'other'];

    public function __construct(
        private readonly VendorTenancy $tenancy,
        private readonly OrderTransitions $transitions,
        private readonly OrderPresenter $presenter,
    ) {}

    public function index(Request $request, string $business): JsonResponse
    {
        $b = $this->tenancy->business($request, $business, 'orders.view');
        $request->validate([
            'status' => ['sometimes', 'array'],
            'status.*' => ['string', 'max:30'],
            'store' => ['sometimes', 'uuid'],
            'limit' => ['sometimes', 'integer', 'between:1,100'],
            'cursor' => ['sometimes', 'string', 'max:500'],
        ]);
        $q = VendorOrder::query()->where('business_id', $b->id)->with(['order', 'items', 'cancellation', 'refunds'])->orderByDesc('id');
        if ($request->filled('status')) {
            $q->whereIn('status', (array) $request->input('status'));
        }
        if ($request->filled('store')) {
            $q->where('store_id', $this->tenancy->store($b, (string) $request->input('store'))->id);
        }
        $page = $q->cursorPaginate((int) $request->input('limit', 20));

        return response()->json([
            'data' => array_map(fn (VendorOrder $vo) => $this->presenter->vendorOrder($vo, false), $page->items()),
            'meta' => ['next_cursor' => $page->nextCursor()?->encode()],
        ]);
    }

    public function show(Request $request, string $business, string $vendorOrder): JsonResponse
    {
        [, $vo] = $this->find($request, $business, $vendorOrder, 'orders.view');

        return $this->respond($vo);
    }

    public function accept(Request $request, string $business, string $vendorOrder): JsonResponse
    {
        [, $vo] = $this->find($request, $business, $vendorOrder, 'orders.fulfil');

        return $this->respond($this->transitions->accept($vo, $this->actor($request)));
    }

    public function reject(Request $request, string $business, string $vendorOrder): JsonResponse
    {
        $data = $request->validate([
            'reason_code' => ['required', Rule::in(self::REJECT_REASONS)],
            'reason' => ['required_if:reason_code,other', 'nullable', 'string', 'max:500'],
        ]);
        [, $vo] = $this->find($request, $business, $vendorOrder, 'orders.fulfil');

        return $this->respond($this->transitions->reject($vo, $this->actor($request), $data['reason_code'], $data['reason'] ?? null));
    }

    public function preparing(Request $request, string $business, string $vendorOrder): JsonResponse
    {
        [, $vo] = $this->find($request, $business, $vendorOrder, 'orders.fulfil');

        return $this->respond($this->transitions->preparing($vo, $this->actor($request)));
    }

    public function ready(Request $request, string $business, string $vendorOrder): JsonResponse
    {
        [, $vo] = $this->find($request, $business, $vendorOrder, 'orders.fulfil');

        return $this->respond($this->transitions->ready($vo, $this->actor($request)));
    }

    public function readyForPickup(Request $request, string $business, string $vendorOrder): JsonResponse
    {
        [, $vo] = $this->find($request, $business, $vendorOrder, 'orders.fulfil');

        return $this->respond($this->transitions->readyForPickup($vo, $this->actor($request)));
    }

    public function confirmPickup(Request $request, string $business, string $vendorOrder): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'regex:/^[0-9]{6}$/']]);
        [, $vo] = $this->find($request, $business, $vendorOrder, 'orders.fulfil');

        return $this->respond($this->transitions->confirmPickup($vo, $this->actor($request), $data['code']));
    }

    public function cancel(Request $request, string $business, string $vendorOrder): JsonResponse
    {
        $data = $request->validate([
            'reason_code' => ['required', Rule::in(self::CANCEL_REASONS)],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);
        [, $vo] = $this->find($request, $business, $vendorOrder, 'orders.cancel');

        return $this->respond($this->transitions->cancelByVendor($vo, $this->actor($request), $data['reason_code'], $data['reason']));
    }

    public function acceptReturn(Request $request, string $business, string $vendorOrder): JsonResponse
    {
        $data = $request->validate(['restock' => ['required', 'boolean'], 'note' => ['sometimes', 'nullable', 'string', 'max:500']]);
        [, $vo] = $this->find($request, $business, $vendorOrder, 'orders.cancel');

        return $this->respond($this->transitions->acceptReturn($vo, $this->actor($request), (bool) $data['restock'], $data['note'] ?? null));
    }

    public function rejectReturn(Request $request, string $business, string $vendorOrder): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        [, $vo] = $this->find($request, $business, $vendorOrder, 'orders.cancel');

        return $this->respond($this->transitions->rejectReturn($vo, $this->actor($request), $data['reason']));
    }

    /** @return array{0: TenantBusiness, 1: VendorOrder} */
    private function find(Request $request, string $business, string $uuid, string $ability): array
    {
        $b = $this->tenancy->business($request, $business, $ability);
        $vo = VendorOrder::query()->where('business_id', $b->id)->where('uuid', Str::isUuid($uuid) ? $uuid : null)->first()
            ?? throw ProblemException::make(404, 'NOT_FOUND');

        return [$b, $vo];
    }

    private function respond(VendorOrder $vo): JsonResponse
    {
        $vo->load(['order', 'items', 'history', 'cancellation', 'refunds']);

        return response()->json(['data' => $this->presenter->vendorOrder($vo)]);
    }

    private function actor(Request $request): int
    {
        return (int) $request->user()->getAuthIdentifier();
    }
}
