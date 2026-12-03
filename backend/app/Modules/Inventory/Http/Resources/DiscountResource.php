<?php

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Models\Discount;
use App\Modules\Shared\Support\Translations;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Discount */
final class DiscountResource extends JsonResource
{
    public ?string $scopeUuid = null;

    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'name' => Translations::present($this->name, $request),
            'scope' => $this->scope,
            'scope_uuid' => $this->scopeUuid,
            'type' => $this->type,
            'value' => $this->value,
            'currency' => $this->currency,
            'starts_at' => $this->starts_at->toIso8601ZuluString(),
            'ends_at' => $this->ends_at?->toIso8601ZuluString(),
            'max_uses' => $this->max_uses,
            'uses_count' => $this->uses_count,
            'is_active' => $this->is_active,
        ];
    }
}
