<?php

namespace App\Modules\Orders\Services;

use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\Refund;
use App\Modules\Orders\Models\VendorOrder;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Outbox\Outbox;
use Illuminate\Support\Facades\DB;

/**
 * Finance staff decide refunds (FINANCE_ENGINE.md §5). Above `finance.refund_second_approval_over`
 * two different admins must approve. A refund of a TolBazar-delivered order is then handed to the
 * customer in cash (paid); a store that took the cash itself refunded the customer when it took the
 * goods back, so its refund is completed on approval. Finance posts the journal entries from the events.
 */
final class RefundDecisions
{
    public function approve(string $uuid, int $adminId): Refund
    {
        return DB::transaction(function () use ($uuid, $adminId) {
            [$r, $vo] = $this->lock($uuid, ['requested']);
            $needsTwo = $r->amount > (int) config('tolbazar.finance.refund_second_approval_over');
            if ($needsTwo && $r->first_approved_by === null) {
                $r->forceFill(['first_approved_by' => $adminId, 'first_approved_at' => now()])->save();
                Audit::record('orders.refund_first_approval', $r, after: ['amount' => $r->amount]);

                return $r;
            }
            if ($needsTwo && (int) $r->first_approved_by === $adminId) {
                throw ProblemException::make(409, 'SECOND_APPROVER_REQUIRED');
            }
            $storeRefunded = $vo->fulfillment_method !== 'platform_delivery';
            $r->forceFill(['status' => $storeRefunded ? 'completed' : 'approved', 'approved_by' => $adminId, 'approved_at' => now()]
                + ($storeRefunded ? ['paid_at' => now(), 'payment_reference' => 'store'] : []))->save();
            Audit::record('orders.refund_approved', $r, before: ['status' => 'requested'], after: ['status' => $r->status, 'amount' => $r->amount]);
            Outbox::record('orders.refund_approved', 'refund', $r->uuid, $this->payload($r, $vo, $adminId));

            return $r;
        });
    }

    public function pay(string $uuid, int $adminId, ?string $reference): Refund
    {
        return DB::transaction(function () use ($uuid, $adminId, $reference) {
            [$r, $vo] = $this->lock($uuid, ['approved']);
            $r->forceFill(['status' => 'completed', 'paid_by' => $adminId, 'paid_at' => now(), 'payment_reference' => $reference])->save();
            Audit::record('orders.refund_paid', $r, before: ['status' => 'approved'], after: ['status' => 'completed', 'reference' => $reference]);
            Outbox::record('orders.refund_paid', 'refund', $r->uuid, $this->payload($r, $vo, $adminId));

            return $r;
        });
    }

    public function reject(string $uuid, int $adminId, string $reason): Refund
    {
        return DB::transaction(function () use ($uuid, $adminId, $reason) {
            [$r] = $this->lock($uuid, ['requested']);
            $r->forceFill(['status' => 'rejected', 'rejected_by' => $adminId, 'rejection_reason' => mb_substr($reason, 0, 500)])->save();
            Audit::record('orders.refund_rejected', $r, before: ['status' => 'requested'], after: ['status' => 'rejected', 'reason' => $reason]);

            return $r;
        });
    }

    /** @return array{0: Refund, 1: VendorOrder} */
    private function lock(string $uuid, array $from): array
    {
        $r = Refund::query()->where('uuid', $uuid)->lockForUpdate()->first() ?? throw ProblemException::make(404, 'NOT_FOUND');
        if (! in_array($r->status, $from, true)) {
            throw ProblemException::make(409, 'REFUND_NOT_PENDING', ['status' => $r->status]);
        }
        $vo = VendorOrder::query()->findOrFail($r->refundable_id);

        return [$r, $vo];
    }

    private function payload(Refund $r, VendorOrder $vo, int $adminId): array
    {
        return [
            'refund_uuid' => $r->uuid, 'vendor_order_uuid' => $vo->uuid, 'business_id' => $vo->business_id,
            'customer_id' => (int) Order::query()->whereKey($vo->order_id)->value('user_id'),
            'fulfillment_method' => $vo->fulfillment_method, 'amount' => $r->amount, 'total' => $vo->total_amount,
            'delivery_fee' => $vo->delivery_fee_amount, 'currency' => $r->currency, 'actor_id' => $adminId,
        ];
    }
}
