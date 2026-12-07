<?php

namespace App\Modules\Orders\Http\Controllers;

use App\Modules\Orders\Models\Refund;
use App\Modules\Orders\Models\VendorOrder;
use App\Modules\Orders\Services\RefundDecisions;
use App\Modules\Shared\Support\MoneyPresenter;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Refund decisions for finance staff (permission refunds.approve). */
final class AdminRefundController
{
    public function __construct(private readonly RefundDecisions $decisions) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['status' => ['sometimes', Rule::in(['requested', 'approved', 'completed', 'rejected'])]]);
        $rows = Refund::query()->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('id')->limit(100)->get();

        return response()->json(['data' => $rows->map(fn (Refund $r) => $this->present($r))->all()]);
    }

    public function approve(Request $request, string $refund): JsonResponse
    {
        return $this->json($this->decisions->approve($this->uuid($refund), (int) $request->user()->getAuthIdentifier()));
    }

    public function pay(Request $request, string $refund): JsonResponse
    {
        $data = $request->validate(['reference' => ['sometimes', 'nullable', 'string', 'max:120']]);

        return $this->json($this->decisions->pay($this->uuid($refund), (int) $request->user()->getAuthIdentifier(), $data['reference'] ?? null));
    }

    public function reject(Request $request, string $refund): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);

        return $this->json($this->decisions->reject($this->uuid($refund), (int) $request->user()->getAuthIdentifier(), $data['reason']));
    }

    private function uuid(string $v): string
    {
        return Str::isUuid($v) ? $v : '00000000-0000-0000-0000-000000000000';
    }

    private function json(Refund $r): JsonResponse
    {
        return response()->json(['data' => $this->present($r->refresh())]);
    }

    private function present(Refund $r): array
    {
        $vo = VendorOrder::query()->find($r->refundable_id);

        return [
            'uuid' => $r->uuid, 'status' => $r->status, 'amount' => MoneyPresenter::present($r->amount, $r->currency),
            'method' => $r->method, 'reason' => $r->reason,
            'vendor_order' => $vo ? ['uuid' => $vo->uuid, 'number' => $vo->number, 'fulfillment_method' => $vo->fulfillment_method] : null,
            'awaiting_second_approval' => $r->status === 'requested' && $r->first_approved_by !== null,
            'rejection_reason' => $r->rejection_reason, 'payment_reference' => $r->payment_reference,
            'approved_at' => $r->approved_at ? CarbonImmutable::parse($r->approved_at)->utc()->toIso8601ZuluString() : null,
            'paid_at' => $r->paid_at ? CarbonImmutable::parse($r->paid_at)->utc()->toIso8601ZuluString() : null,
            'created_at' => $r->created_at?->toIso8601ZuluString(),
        ];
    }
}
