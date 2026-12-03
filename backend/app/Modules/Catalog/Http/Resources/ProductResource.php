<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\Product;
use App\Modules\Shared\Support\Translations;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Vendor/admin view of a product (includes workflow fields). @mixin Product */
final class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $this->resource->loadMissing(['category', 'variants', 'images']);
        ImageResource::$variantUuids = $this->variants->pluck('uuid', 'id')->all();

        return [
            'uuid' => $this->uuid,
            'slug' => $this->slug,
            'name' => Translations::present($this->name, $request),
            'description' => Translations::present($this->description, $request),
            'brand' => $this->brand,
            'condition' => $this->condition,
            'category' => ['uuid' => $this->category->uuid, 'slug' => $this->category->slug, 'name' => Translations::resolve($this->category->name)],
            'attributes' => (object) ($this->getAttribute('attributes') ?? []),
            'status' => $this->status,
            'status_reason' => $this->status_reason,
            'has_variants' => $this->has_variants,
            'variants' => VariantResource::collection($this->variants)->toArray($request),
            'images' => ImageResource::collection($this->images)->toArray($request),
            'submitted_at' => $this->submitted_at?->toIso8601ZuluString(),
            'approved_at' => $this->approved_at?->toIso8601ZuluString(),
            'created_at' => $this->created_at?->toIso8601ZuluString(),
            'updated_at' => $this->updated_at?->toIso8601ZuluString(),
        ];
    }
}
