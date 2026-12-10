<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Modules\Catalog\Http\Resources\ProductResource;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Services\AttributeValues;
use App\Modules\Catalog\Services\CategoryTree;
use App\Modules\Catalog\Services\ProductLocator;
use App\Modules\Catalog\Services\ProductWorkflow;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Support\Translations;
use App\Modules\Shared\Validation\TranslatableText;
use App\Modules\Vendor\Contracts\VendorTenancy;
use App\Modules\Verticals\Contracts\VerticalDetails;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Vendor product management — acceptance scenario 4 ("vendor adds product").
 * Products belong to a business; stores sell them through offers (Inventory module).
 */
final class ProductController
{
    public function __construct(
        private readonly VendorTenancy $tenancy,
        private readonly ProductLocator $locator,
        private readonly CategoryTree $tree,
        private readonly AttributeValues $attrs,
        private readonly ProductWorkflow $workflow,
        private readonly VerticalDetails $verticals,
    ) {}

    public function index(Request $request, string $business): JsonResponse
    {
        $b = $this->tenancy->business($request, $business, 'catalog.view');
        $request->validate([
            'status' => ['sometimes', Rule::in(['draft', 'pending_review', 'approved', 'rejected', 'archived'])],
            'q' => ['sometimes', 'string', 'max:100'],
            'limit' => ['sometimes', 'integer', 'between:1,100'],
            'cursor' => ['sometimes', 'string', 'max:500'],
        ]);
        $q = Product::query()->where('business_id', $b->id)->with(['category', 'variants', 'images'])->orderByDesc('id');
        if ($request->filled('status')) {
            $q->where('status', $request->input('status'));
        }
        if ($request->filled('q')) {
            $term = '%'.addcslashes((string) $request->input('q'), '%_\\').'%';
            $q->where(fn ($w) => $w->whereRaw("name->>'ps' ILIKE ?", [$term])->orWhereRaw("name->>'fa' ILIKE ?", [$term])
                ->orWhereRaw("name->>'en' ILIKE ?", [$term])->orWhereHas('variants', fn ($v) => $v->where('sku', 'ILIKE', $term)));
        }
        $page = $q->cursorPaginate((int) $request->input('limit', 20));

        return response()->json([
            'data' => ProductResource::collection($page->items())->toArray($request),
            'meta' => ['next_cursor' => $page->nextCursor()?->encode()],
        ]);
    }

    /**
     * Create a product as a draft. Without `variants`, a single default variant is created.
     */
    public function store(Request $request, string $business): JsonResponse
    {
        $b = $this->tenancy->business($request, $business, 'catalog.manage');
        if (in_array($b->status, ['suspended', 'rejected'], true)) {
            throw ProblemException::make(409, 'BUSINESS_NOT_ELIGIBLE', ['status' => $b->status]);
        }
        $data = $request->validate($this->rules(true) + [
            'variants' => ['sometimes', 'array', 'min:1', 'max:'.config('tolbazar.catalog.max_variants_per_product')],
            'variants.*.sku' => ['sometimes', 'nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9][A-Za-z0-9._-]*$/', 'distinct:ignore_case'],
            'variants.*.attributes' => ['sometimes', 'array', 'max:5'],
            'variants.*.attributes.*' => ['string', 'max:60'],
            'variants.*.barcode' => ['sometimes', 'nullable', 'string', 'max:32', 'regex:/^[0-9A-Za-z-]+$/'],
            'variants.*.weight_grams' => ['sometimes', 'nullable', 'integer', 'between:1,10000000'],
        ]);
        $category = $this->category($data['category_uuid']);

        $p = DB::transaction(function () use ($b, $data, $category) {
            $p = new Product;
            $p->business_id = $b->id;
            $p->category_id = $category->id;
            $this->apply($p, $data, $category);
            $p->slug = $this->uniqueSlug($b->id, $data['slug'] ?? null, $p->name);
            $variants = $data['variants'] ?? [[]];
            $p->has_variants = count($variants) > 1 || ! empty($variants[0]['attributes'] ?? []);
            $p->status = Product::DRAFT;
            $p->save();
            foreach (array_values($variants) as $i => $v) {
                self::newVariant($p, $v, $i === 0);
            }
            $this->details($p, $data, $category);
            Audit::record('vendor.product_created', $p, after: ['product' => $p->uuid, 'business' => $b->uuid]);

            return $p;
        });

        return (new ProductResource($p->refresh()))->response()->setStatusCode(201);
    }

    public function show(Request $request, string $business, string $product): ProductResource
    {
        $b = $this->tenancy->business($request, $business, 'catalog.view');

        return new ProductResource($this->locator->product($b, $product));
    }

    /**
     * Edit product content. Changing reviewed content (name, description, category, brand,
     * condition, attributes) of an approved product sends it back to review (off sale meanwhile).
     */
    public function update(Request $request, string $business, string $product): JsonResponse
    {
        $b = $this->tenancy->business($request, $business, 'catalog.manage');
        $data = $request->validate($this->rules(false));

        $p = DB::transaction(function () use ($b, $product, $data, $request) {
            $p = $this->locator->product($b, $product, lock: true);
            if ($p->status === Product::PENDING_REVIEW) {
                throw ProblemException::make(409, 'PRODUCT_UNDER_REVIEW');
            }
            $category = isset($data['category_uuid']) ? $this->category($data['category_uuid']) : $p->category;
            $p->category_id = $category->id;
            $this->apply($p, $data, $category);
            if (isset($data['slug']) && $data['slug'] !== $p->getOriginal('slug')) {
                $p->slug = $this->uniqueSlug($b->id, $data['slug'], $p->name, $p->id);
            }
            $reviewChanged = $p->isDirty(Product::REVIEWED_FIELDS);
            $p->save();
            // Vertical details (a car's year, a house's area) are reviewed content too.
            $reviewChanged = $this->details($p, $data, $category) || $reviewChanged;
            if ($p->status === Product::APPROVED && $reviewChanged) {
                $this->workflow->submit($p, $request->user()->getAuthIdentifier(), 'content_changed');
            } elseif ($p->status === Product::APPROVED && $p->wasChanged()) {
                $this->workflow->touched($p);
            }
            Audit::record('vendor.product_updated', $p, after: ['product' => $p->uuid, 'fields' => array_keys($data)]);

            return $p;
        });

        return (new ProductResource($p->refresh()))->response();
    }

    /** Send a draft (or rejected) product for review. */
    public function submit(Request $request, string $business, string $product): ProductResource
    {
        $b = $this->tenancy->business($request, $business, 'catalog.manage');
        $p = DB::transaction(function () use ($b, $product, $request) {
            $p = $this->locator->product($b, $product, lock: true);
            if (! in_array($p->status, [Product::DRAFT, Product::REJECTED], true)) {
                throw ProblemException::make(409, 'PRODUCT_INVALID_TRANSITION', ['status' => $p->status]);
            }
            $missing = [];
            if (! $b->isApproved()) {
                $missing[] = 'business_approved';
            }
            if (! $this->tree->isUsable($p->category_id)) {
                $missing[] = 'active_category';
            }
            if (! $p->variants()->where('is_active', true)->exists()) {
                $missing[] = 'variant';
            }
            if (! $p->images()->exists()) {
                $missing[] = 'image';
            }
            if ($this->verticals->needsDetails($p->category->vertical) && ! $this->verticals->has('product', $p->id, $p->category->vertical)) {
                $missing[] = 'vertical_details';
            }
            $req = $this->attrs->missingRequired($this->tree->attributesFor($p->category_id), $p->getAttribute('attributes') ?? []);
            if ($req !== []) {
                $missing[] = 'required_attributes';
            }
            if ($missing !== []) {
                throw ProblemException::make(409, 'PRODUCT_NOT_READY', ['missing' => $missing, 'attributes' => $req]);
            }
            $this->workflow->submit($p, $request->user()->getAuthIdentifier());

            return $p;
        });

        return new ProductResource($p->refresh());
    }

    public function archive(Request $request, string $business, string $product): ProductResource
    {
        return $this->simpleTransition($request, $business, $product, fn (Product $p) => $this->workflow->archive($p), 'vendor.product_archived');
    }

    /** Archived → draft (must be submitted again). */
    public function restore(Request $request, string $business, string $product): ProductResource
    {
        return $this->simpleTransition($request, $business, $product, fn (Product $p) => $this->workflow->restore($p), 'vendor.product_restored');
    }

    /** Soft-deletes a product that is not live (draft, rejected or archived). */
    public function destroy(Request $request, string $business, string $product): JsonResponse
    {
        $b = $this->tenancy->business($request, $business, 'catalog.manage');
        DB::transaction(function () use ($b, $product) {
            $p = $this->locator->product($b, $product, lock: true);
            if (! in_array($p->status, [Product::DRAFT, Product::REJECTED, Product::ARCHIVED], true)) {
                throw ProblemException::make(409, 'PRODUCT_INVALID_TRANSITION', ['status' => $p->status]);
            }
            $this->workflow->deleted($p);
            $p->delete();
            Audit::record('vendor.product_deleted', $p, ['product' => $p->uuid]);
        });

        return response()->json(null, 204);
    }

    private function simpleTransition(Request $request, string $business, string $product, \Closure $fn, string $action): ProductResource
    {
        $b = $this->tenancy->business($request, $business, 'catalog.manage');
        $p = DB::transaction(function () use ($b, $product, $fn, $action) {
            $p = $this->locator->product($b, $product, lock: true);
            $from = $p->status;
            $fn($p);
            Audit::record($action, $p, ['status' => $from], ['status' => $p->status]);

            return $p;
        });

        return new ProductResource($p->refresh());
    }

    /** @internal shared with VariantController */
    public static function newVariant(Product $p, array $v, bool $default): ProductVariant
    {
        $variant = new ProductVariant([
            'sku' => $v['sku'] ?? null ?: 'TB-'.strtoupper(Str::random(10)),
            'attributes' => array_map('trim', $v['attributes'] ?? []),
            'barcode' => $v['barcode'] ?? null,
            'weight_grams' => $v['weight_grams'] ?? null,
            'is_default' => $default,
        ]);
        $variant->product_id = $p->id;
        $variant->save();

        return $variant;
    }

    private function category(string $uuid): Category
    {
        $c = Category::query()->where('uuid', $uuid)->first();
        if ($c === null || ! $this->tree->isUsable($c->id)) {
            throw ProblemException::make(422, 'CATEGORY_NOT_AVAILABLE');
        }

        return $c;
    }

    private function apply(Product $p, array $data, Category $category): void
    {
        foreach (['name', 'description'] as $f) {
            if (array_key_exists($f, $data)) {
                $p->{$f} = $data[$f] === null ? null : Translations::clean($data[$f]);
            }
        }
        foreach (['brand', 'condition'] as $f) {
            if (array_key_exists($f, $data)) {
                $p->{$f} = is_string($data[$f]) ? trim($data[$f]) : $data[$f];
            }
        }
        $defs = $this->tree->attributesFor($category->id);
        if (array_key_exists('attributes', $data)) {
            $p->setAttribute('attributes', $this->attrs->normalize($defs, $data['attributes'] ?? []));
        } elseif ($p->isDirty('category_id')) {
            // Keep only values the new category still defines.
            $p->setAttribute('attributes', array_intersect_key($p->getAttribute('attributes') ?? [], $defs->all()));
        }
    }

    /**
     * Saves `details` for the category's vertical (RATING_SYSTEM.md Part B); details of another
     * vertical are dropped when the category changes. True when the stored details changed.
     */
    private function details(Product $p, array $data, Category $category): bool
    {
        $vertical = $category->vertical;
        if (! $this->verticals->needsDetails($vertical)) {
            return $this->verticals->clear('product', $p->id);
        }
        if (($data['details'] ?? null) === null) {
            return ! $this->verticals->has('product', $p->id, $vertical) && $this->verticals->clear('product', $p->id);
        }

        return $this->verticals->put('product', $p->id, $vertical, $this->verticals->validate($vertical, $data['details'], 'product'));
    }

    private function uniqueSlug(int $businessId, ?string $wanted, array $name, ?int $ignoreId = null): string
    {
        $base = $wanted ?: Str::slug($name['en'] ?? '') ?: 'p-'.strtolower(Str::random(8));
        $base = substr($base, 0, 70);
        $slug = $base;
        for ($i = 2; Product::query()->where('business_id', $businessId)->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '<>', $ignoreId))->exists(); $i++) {
            if ($wanted !== null) {
                throw ValidationException::withMessages(['slug' => 'UNIQUE']);
            }
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    private function rules(bool $creating): array
    {
        $req = $creating ? 'required' : 'sometimes';

        return [
            'category_uuid' => [$req, 'uuid'],
            'name' => [$req, new TranslatableText(150, 2)],
            'slug' => ['sometimes', 'string', 'min:2', 'max:70', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/'],
            'description' => ['sometimes', 'nullable', new TranslatableText(5000)],
            'brand' => ['sometimes', 'nullable', 'string', 'max:120'],
            'condition' => ['sometimes', Rule::in(Product::CONDITIONS)],
            'attributes' => ['sometimes', 'array'],
            // Real estate, vehicle and handicraft details; checked against the category's vertical.
            'details' => ['sometimes', 'nullable', 'array'],
        ];
    }
}
