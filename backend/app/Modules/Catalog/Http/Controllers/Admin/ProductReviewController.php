<?php

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Modules\Catalog\Http\Resources\ProductResource;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Services\ProductWorkflow;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Vendor\Contracts\VendorTenancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Product moderation (`products.review`). Every decision is audited and logged in product_approvals. */
final class ProductReviewController
{
    public function __construct(private readonly ProductWorkflow $workflow) {}

    /** Products by status (default: the review queue, oldest submission first). */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['sometimes', Rule::in(['draft', 'pending_review', 'approved', 'rejected', 'archived'])],
            'limit' => ['sometimes', 'integer', 'between:1,100'],
            'cursor' => ['sometimes', 'string', 'max:500'],
        ]);
        $page = Product::query()->where('status', $request->input('status', Product::PENDING_REVIEW))
            ->with(['category', 'variants', 'images'])
            ->orderBy('submitted_at')->orderBy('id')
            ->cursorPaginate((int) $request->input('limit', 20));

        return response()->json([
            'data' => ProductResource::collection($page->items())->toArray($request),
            'meta' => ['next_cursor' => $page->nextCursor()?->encode()],
        ]);
    }

    public function show(Request $request, string $product): JsonResponse
    {
        $p = $this->find($product);
        $history = $p->approvals()->get()->map(fn ($a) => [
            'action' => $a->action, 'reason' => $a->reason, 'created_at' => $a->created_at->toIso8601ZuluString(),
        ]);

        return response()->json(['data' => (new ProductResource($p))->toArray($request) + [
            'business' => app(VendorTenancy::class)->businessSummary($p->business_id),
            'history' => $history,
        ]]);
    }

    public function approve(Request $request, string $product): ProductResource
    {
        return $this->decide($request, $product, false);
    }

    public function reject(Request $request, string $product): ProductResource
    {
        return $this->decide($request, $product, true);
    }

    private function decide(Request $request, string $product, bool $reject): ProductResource
    {
        $data = $request->validate(['reason' => [$reject ? 'required' : 'nullable', 'string', 'min:3', 'max:1000']]);
        $p = DB::transaction(function () use ($product, $reject, $data, $request) {
            $p = Product::query()->lockForUpdate()->findOrFail($this->find($product)->id);
            $admin = (int) $request->user()->getAuthIdentifier();
            $reject ? $this->workflow->reject($p, $admin, $data['reason']) : $this->workflow->approve($p, $admin);
            Audit::record($reject ? 'admin.product_rejected' : 'admin.product_approved', $p,
                ['status' => Product::PENDING_REVIEW], ['status' => $p->status, 'reason' => $data['reason'] ?? null], actorRole: 'admin');

            return $p;
        });

        return new ProductResource($p->refresh());
    }

    private function find(string $uuid): Product
    {
        return Product::query()->where('uuid', Str::isUuid($uuid) ? $uuid : null)->first()
            ?? throw ProblemException::make(404, 'NOT_FOUND');
    }
}
