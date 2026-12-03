<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductApproval;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Outbox\Outbox;

/**
 * Product status changes. Every change writes product_approvals (when it is a review
 * action) and an outbox event, in the caller's transaction.
 *
 *   draft | rejected ──submit──▶ pending_review ──approve──▶ approved
 *                                       └──────reject──▶ rejected
 *   approved ──content edit──▶ pending_review   (re-review; off sale meanwhile)
 *   any (not archived) ──archive──▶ archived ──restore──▶ draft
 */
final class ProductWorkflow
{
    public function submit(Product $p, ?int $actorId, ?string $reason = null): void
    {
        $this->move($p, Product::PENDING_REVIEW, ['submitted_at' => now(), 'status_reason' => null]);
        ProductApproval::query()->create(['product_id' => $p->id, 'action' => 'submitted', 'actor_id' => $actorId, 'reason' => $reason]);
    }

    public function approve(Product $p, int $adminId): void
    {
        $this->assertFrom($p, [Product::PENDING_REVIEW]);
        $this->move($p, Product::APPROVED, ['approved_at' => now(), 'status_reason' => null]);
        ProductApproval::query()->create(['product_id' => $p->id, 'action' => 'approved', 'actor_id' => $adminId]);
    }

    public function reject(Product $p, int $adminId, string $reason): void
    {
        $this->assertFrom($p, [Product::PENDING_REVIEW]);
        $this->move($p, Product::REJECTED, ['status_reason' => $reason]);
        ProductApproval::query()->create(['product_id' => $p->id, 'action' => 'rejected', 'actor_id' => $adminId, 'reason' => $reason]);
    }

    public function archive(Product $p): void
    {
        $this->assertFrom($p, [Product::DRAFT, Product::PENDING_REVIEW, Product::APPROVED, Product::REJECTED]);
        $this->move($p, Product::ARCHIVED, []);
    }

    public function restore(Product $p): void
    {
        $this->assertFrom($p, [Product::ARCHIVED]);
        $this->move($p, Product::DRAFT, ['status_reason' => null]);
    }

    /** A visible change that keeps the status (variants, images): projections refresh. */
    public function touched(Product $p): void
    {
        Outbox::record('catalog.product_updated', 'product', $p->uuid, $this->payload($p, $p->status, $p->status));
    }

    public function deleted(Product $p): void
    {
        Outbox::record('catalog.product_status_changed', 'product', $p->uuid, $this->payload($p, $p->status, 'deleted'));
    }

    private function move(Product $p, string $to, array $attrs): void
    {
        $from = $p->status;
        $p->forceFill(['status' => $to] + $attrs)->save();
        Outbox::record('catalog.product_status_changed', 'product', $p->uuid, $this->payload($p, $from, $to));
    }

    private function assertFrom(Product $p, array $allowed): void
    {
        if (! in_array($p->status, $allowed, true)) {
            throw ProblemException::make(409, 'PRODUCT_INVALID_TRANSITION', ['status' => $p->status]);
        }
    }

    private function payload(Product $p, string $from, string $to): array
    {
        return ['product_uuid' => $p->uuid, 'product_id' => $p->id, 'business_id' => $p->business_id, 'from' => $from, 'to' => $to];
    }
}
