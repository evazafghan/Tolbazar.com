<?php

namespace App\Modules\Vendor\Http\Controllers\Admin;

use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Outbox\Outbox;
use App\Modules\Vendor\Http\Controllers\DocumentController;
use App\Modules\Vendor\Http\Resources\BusinessResource;
use App\Modules\Vendor\Http\Resources\DocumentResource;
use App\Modules\Vendor\Models\Business;
use App\Modules\Vendor\Models\BusinessDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin review of vendor applications (acceptance scenario 2, admin side).
 * Requires an admin token and the `businesses.review` permission. Every write is audited.
 */
final class BusinessReviewController
{
    /** Businesses, filterable by status (default: waiting for review, oldest first). */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['sometimes', Rule::in(['draft', 'pending_review', 'approved', 'suspended', 'rejected'])],
            'limit' => ['sometimes', 'integer', 'between:1,100'],
            'cursor' => ['sometimes', 'string', 'max:500'],
        ]);
        $page = Business::query()->where('status', $request->input('status', Business::PENDING_REVIEW))
            ->orderBy('submitted_at')->orderBy('id')
            ->cursorPaginate((int) $request->input('limit', 20));

        return response()->json([
            'data' => BusinessResource::collection($page->items())->toArray($request),
            'meta' => ['next_cursor' => $page->nextCursor()?->encode()],
        ]);
    }

    public function show(Request $request, string $business): JsonResponse
    {
        $b = $this->find($business);

        return response()->json(['data' => (new BusinessResource($b))->toArray($request) + [
            'documents' => DocumentResource::collection($b->documents()->orderBy('id')->get())->toArray($request),
            'member_count' => $b->members()->where('status', 'active')->count(),
            'store_count' => $b->stores()->count(),
        ]]);
    }

    public function approve(Request $request, string $business): BusinessResource
    {
        return $this->transition($request, $business, Business::APPROVED, 'vendor.business_approved', fromStatus: Business::PENDING_REVIEW);
    }

    public function reject(Request $request, string $business): BusinessResource
    {
        return $this->transition($request, $business, Business::REJECTED, 'vendor.business_rejected', true);
    }

    public function suspend(Request $request, string $business): BusinessResource
    {
        return $this->transition($request, $business, Business::SUSPENDED, 'vendor.business_suspended', true);
    }

    public function reinstate(Request $request, string $business): BusinessResource
    {
        return $this->transition($request, $business, Business::APPROVED, 'vendor.business_reinstated', fromStatus: Business::SUSPENDED);
    }

    /** Mark a document approved or rejected. */
    public function reviewDocument(Request $request, string $business, string $document): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
            'notes' => [$request->input('status') === 'rejected' ? 'required' : 'nullable', 'string', 'max:1000'],
        ]);
        $b = $this->find($business);
        $doc = $this->findDocument($b, $document);

        DB::transaction(function () use ($b, $doc, $data, $request) {
            $before = $doc->status;
            $doc->forceFill([
                'status' => $data['status'], 'notes' => $data['notes'] ?? null,
                'reviewed_by' => $request->user()->getAuthIdentifier(), 'reviewed_at' => now(),
            ])->save();
            Audit::record('admin.business_document_reviewed', $b, ['document' => $doc->uuid, 'status' => $before], ['status' => $doc->status, 'notes' => $doc->notes], actorRole: 'admin');
        });

        return (new DocumentResource($doc))->response();
    }

    public function downloadDocument(Request $request, string $business, string $document): StreamedResponse
    {
        $b = $this->find($business);
        $doc = $this->findDocument($b, $document);
        Audit::record('admin.business_document_viewed', $b, after: ['document' => $doc->uuid], actorRole: 'admin');

        return DocumentController::stream($doc);
    }

    private function transition(Request $request, string $business, string $to, string $event, bool $reasonRequired = false, ?string $fromStatus = null): BusinessResource
    {
        $data = $request->validate(['reason' => [$reasonRequired ? 'required' : 'nullable', 'string', 'min:3', 'max:1000']]);
        $b = $this->find($business);

        DB::transaction(function () use ($b, $to, $event, $data, $request, $fromStatus) {
            $b = Business::query()->lockForUpdate()->findOrFail($b->id);
            if (! $b->canTransitionTo($to, 'admin') || ($fromStatus !== null && $b->status !== $fromStatus)) {
                throw ProblemException::make(409, 'BUSINESS_INVALID_TRANSITION', ['status' => $b->status]);
            }
            $from = $b->status;
            $attrs = ['status' => $to, 'status_reason' => $data['reason'] ?? null];
            if ($to === Business::APPROVED && $b->approved_at === null) {
                $attrs += ['approved_by' => $request->user()->getAuthIdentifier(), 'approved_at' => now()];
            }
            $b->forceFill($attrs)->save();

            Audit::record('admin.'.$event, $b, ['status' => $from], ['status' => $to, 'reason' => $attrs['status_reason']], actorRole: 'admin');
            Outbox::record($event, 'business', $b->uuid, ['business_uuid' => $b->uuid, 'business_id' => $b->id, 'from' => $from, 'to' => $to]);
        });

        return new BusinessResource($b->refresh());
    }

    private function find(string $uuid): Business
    {
        return Business::query()->where('uuid', Str::isUuid($uuid) ? $uuid : null)->first()
            ?? throw ProblemException::make(404, 'NOT_FOUND');
    }

    private function findDocument(Business $b, string $uuid): BusinessDocument
    {
        return $b->documents()->where('uuid', Str::isUuid($uuid) ? $uuid : null)->first()
            ?? throw ProblemException::make(404, 'NOT_FOUND');
    }
}
