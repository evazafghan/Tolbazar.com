<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Contracts\ProductCatalog;
use App\Modules\Catalog\Contracts\VariantRef;
use App\Modules\Catalog\Http\Resources\AttributeResource;
use App\Modules\Catalog\Http\Resources\ImageResource;
use App\Modules\Catalog\Http\Resources\VariantResource;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Shared\Support\Translations;
use App\Modules\Verticals\Contracts\VerticalDetails;
use Illuminate\Support\Str;

final class EloquentProductCatalog implements ProductCatalog
{
    public function __construct(private readonly CategoryTree $tree, private readonly VerticalDetails $verticals) {}

    public function variantForBusiness(int $businessId, string $variantUuid): ?VariantRef
    {
        if (! Str::isUuid($variantUuid)) {
            return null;
        }
        $v = ProductVariant::query()->where('uuid', $variantUuid)
            ->whereHas('product', fn ($q) => $q->where('business_id', $businessId))->with('product')->first();

        return $v ? $this->ref($v) : null;
    }

    public function variants(array $variantIds): array
    {
        if ($variantIds === []) {
            return [];
        }

        return ProductVariant::query()->whereIn('id', $variantIds)->with(['product' => fn ($q) => $q->withTrashed()])->get()
            ->filter(fn ($v) => $v->product !== null && $v->product->deleted_at === null)
            ->mapWithKeys(fn ($v) => [$v->id => $this->ref($v)])->all();
    }

    public function productIdForBusiness(int $businessId, string $productUuid): ?int
    {
        return Str::isUuid($productUuid)
            ? Product::query()->where('business_id', $businessId)->where('uuid', $productUuid)->value('id')
            : null;
    }

    public function categoryIdByUuid(string $uuid): ?int
    {
        return Str::isUuid($uuid) ? Category::query()->where('uuid', $uuid)->value('id') : null;
    }

    public function activeCategoryIdBySlug(string $slug): ?int
    {
        $id = Category::query()->where('slug', $slug)->value('id');

        return $id && $this->tree->isUsable($id) ? $id : null;
    }

    public function categoryPath(int $categoryId): array
    {
        return array_map(fn (Category $c) => $c->id, $this->tree->path($categoryId));
    }

    public function categoryWithDescendants(int $categoryId): array
    {
        return $this->tree->descendantIds($categoryId);
    }

    public function categoryNames(int $categoryId): array
    {
        $out = [];
        foreach ($this->tree->path($categoryId) as $c) {
            array_push($out, ...array_values($c->name ?? []));
        }

        return array_values(array_unique($out));
    }

    public function categorySummary(int $categoryId): ?array
    {
        $c = Category::query()->find($categoryId);

        return $c ? ['uuid' => $c->uuid, 'slug' => $c->slug, 'name' => (array) $c->name, 'is_active' => (bool) $c->is_active, 'vertical' => $c->vertical] : null;
    }

    public function publicUuid(string $type, int $id): ?string
    {
        $model = match ($type) {
            'category' => Category::query(),
            'product' => Product::withTrashed(),
            'variant' => ProductVariant::query(),
        };

        return $model->whereKey($id)->value('uuid');
    }

    public function publicProduct(string $productUuid): ?array
    {
        if (! Str::isUuid($productUuid)) {
            return null;
        }
        $p = Product::query()->where('uuid', $productUuid)->where('status', Product::APPROVED)
            ->with(['category', 'images', 'variants' => fn ($q) => $q->where('is_active', true)])->first();
        if ($p === null) {
            return null;
        }
        $request = request();
        ImageResource::$variantUuids = $p->variants->pluck('uuid', 'id')->all();
        $defs = $this->tree->attributesFor($p->category_id);
        $values = $p->getAttribute('attributes') ?? [];
        $attributes = [];
        foreach ($defs as $code => $def) {
            if (array_key_exists($code, $values)) {
                $attributes[] = (new AttributeResource($def))->toArray($request) + ['value' => $values[$code]];
            }
        }

        return [
            'uuid' => $p->uuid,
            'name' => Translations::resolve($p->name),
            'description' => Translations::resolve($p->description),
            'brand' => $p->brand,
            'condition' => $p->condition,
            'category' => ['uuid' => $p->category->uuid, 'slug' => $p->category->slug, 'name' => Translations::resolve($p->category->name), 'vertical' => $p->category->vertical],
            'breadcrumb' => array_map(fn (Category $c) => ['slug' => $c->slug, 'name' => Translations::resolve($c->name)], $this->tree->path($p->category_id)),
            'attributes' => $attributes,
            'variants' => VariantResource::collection($p->variants)->toArray($request),
            'images' => ImageResource::collection($p->images)->toArray($request),
            // Real estate, vehicle and handicraft details (never the VIN); enquiry-only items are not
            // sold through the cart: customers contact the store (RATING_SYSTEM.md Part B).
            'details' => $this->verticals->present('product', [$p->id])[$p->id] ?? null,
            'enquiry_only' => $this->verticals->enquiryOnly($p->category->vertical),
        ];
    }

    private function ref(ProductVariant $v): VariantRef
    {
        $p = $v->product;

        return new VariantRef($v->id, $v->uuid, $v->sku, $v->is_active, $p->id, $p->uuid, $p->status, $p->business_id, $p->category_id);
    }

    public function categoriesOfProducts(array $productUuids): array
    {
        $uuids = array_values(array_filter($productUuids, fn ($u) => is_string($u) && Str::isUuid($u)));

        return $uuids === [] ? [] : Product::query()->whereIn('uuid', $uuids)->pluck('category_id', 'uuid')->map(fn ($v) => (int) $v)->all();
    }
}
