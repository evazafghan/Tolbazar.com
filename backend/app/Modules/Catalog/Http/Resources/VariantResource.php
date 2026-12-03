<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ProductVariant */
final class VariantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'sku' => $this->sku,
            'attributes' => (object) ($this->getAttribute('attributes') ?? []),
            'barcode' => $this->barcode,
            'weight_grams' => $this->weight_grams,
            'is_default' => $this->is_default,
            'is_active' => $this->is_active,
        ];
    }
}
