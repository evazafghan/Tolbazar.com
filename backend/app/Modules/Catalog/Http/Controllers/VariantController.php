<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Modules\Catalog\Http\Resources\VariantResource;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Services\ProductLocator;
use App\Modules\Catalog\Services\ProductWorkflow;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Vendor\Contracts\VendorTenancy;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Variants (SKUs) of a product. Variant edits do not need a new review. */
final class VariantController
{
    public function __construct(
        private readonly VendorTenancy $tenancy,
        private readonly ProductLocator $locator,
        private readonly ProductWorkflow $workflow,
    ) {}

    public function store(Request $request, string $business, string $product): JsonResponse
    {
        $b = $this->tenancy->business($request, $business, 'catalog.manage');
        $v = DB::transaction(function () use ($b, $product, $request) {
            $p = $this->locator->product($b, $product, lock: true);
            $this->assertEditable($p);
            if ($p->variants()->count() >= config('tolbazar.catalog.max_variants_per_product')) {
                throw ProblemException::make(422, 'VARIANT_LIMIT_REACHED', ['limit' => config('tolbazar.catalog.max_variants_per_product')]);
            }
            $data = $request->validate($this->rules($p));
            $v = ProductController::newVariant($p, $data, ! $p->variants()->exists());
            $p->forceFill(['has_variants' => true])->save();
            $this->touch($p);
            Audit::record('vendor.variant_created', $p, after: ['variant' => $v->uuid, 'sku' => $v->sku]);

            return $v;
        });

        return (new VariantResource($v->refresh()))->response()->setStatusCode(201);
    }

    /** Edit a variant; `is_default: true` makes it the default, `is_active: false` hides it. */
    public function update(Request $request, string $business, string $product, string $variant): VariantResource
    {
        $b = $this->tenancy->business($request, $business, 'catalog.manage');
        $v = DB::transaction(function () use ($b, $product, $variant, $request) {
            $p = $this->locator->product($b, $product, lock: true);
            $this->assertEditable($p);
            $v = $this->locator->variant($p, $variant);
            $data = $request->validate($this->rules($p, $v->id) + ['is_default' => ['sometimes', 'accepted'], 'is_active' => ['sometimes', 'boolean']]);
            foreach (['sku', 'barcode', 'weight_grams', 'is_active'] as $f) {
                if (array_key_exists($f, $data)) {
                    $v->{$f} = $data[$f];
                }
            }
            if (array_key_exists('attributes', $data)) {
                $v->setAttribute('attributes', array_map('trim', $data['attributes'] ?? []));
            }
            if (! empty($data['is_default']) && ! $v->is_default) {
                $p->variants()->where('is_default', true)->update(['is_default' => false]);
                $v->is_default = true;
                $v->is_active = true;
            }
            if ($v->is_default && $v->isDirty('is_active') && ! $v->is_active) {
                throw ProblemException::make(409, 'DEFAULT_VARIANT_REQUIRED');
            }
            $v->save();
            $this->touch($p);
            Audit::record('vendor.variant_updated', $p, after: ['variant' => $v->uuid, 'fields' => array_keys($data)]);

            return $v;
        });

        return new VariantResource($v->refresh());
    }

    /** Deletes a variant that is not the default and has no store offers (deactivate it otherwise). */
    public function destroy(Request $request, string $business, string $product, string $variant): JsonResponse
    {
        $b = $this->tenancy->business($request, $business, 'catalog.manage');
        DB::transaction(function () use ($b, $product, $variant) {
            $p = $this->locator->product($b, $product, lock: true);
            $this->assertEditable($p);
            $v = $this->locator->variant($p, $variant);
            if ($v->is_default) {
                throw ProblemException::make(409, 'DEFAULT_VARIANT_REQUIRED');
            }
            try {
                DB::transaction(fn () => $v->delete());
            } catch (QueryException $e) {
                if ($e->getCode() === '23503') {
                    throw ProblemException::make(409, 'VARIANT_HAS_OFFERS');
                }
                throw $e;
            }
            $this->touch($p);
            Audit::record('vendor.variant_deleted', $p, ['variant' => $v->uuid, 'sku' => $v->sku]);
        });

        return response()->json(null, 204);
    }

    private function touch(Product $p): void
    {
        if ($p->status === Product::APPROVED) {
            $this->workflow->touched($p);
        }
    }

    private function assertEditable(Product $p): void
    {
        if ($p->status === Product::PENDING_REVIEW) {
            throw ProblemException::make(409, 'PRODUCT_UNDER_REVIEW');
        }
    }

    private function rules(Product $p, ?int $ignoreId = null): array
    {
        return [
            'sku' => [$ignoreId ? 'sometimes' : 'nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9][A-Za-z0-9._-]*$/',
                Rule::unique('product_variants', 'sku')->where('product_id', $p->id)->ignore($ignoreId)],
            'attributes' => ['sometimes', 'array', 'max:5'],
            'attributes.*' => ['string', 'max:60'],
            'barcode' => ['sometimes', 'nullable', 'string', 'max:32', 'regex:/^[0-9A-Za-z-]+$/'],
            'weight_grams' => ['sometimes', 'nullable', 'integer', 'between:1,10000000'],
        ];
    }
}
