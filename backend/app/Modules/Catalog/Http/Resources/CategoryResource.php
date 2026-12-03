<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\Category;
use App\Modules\Shared\Support\Translations;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Category */
final class CategoryResource extends JsonResource
{
    private bool $admin = false;

    private ?string $parentUuid = null;

    public function forAdmin(?string $parentUuid): self
    {
        $this->admin = true;
        $this->parentUuid = $parentUuid;

        return $this;
    }

    public function toArray(Request $request): array
    {
        $base = [
            'uuid' => $this->uuid,
            'slug' => $this->slug,
            'name' => Translations::present($this->name, $request),
            'description' => Translations::present($this->description, $request),
            'icon' => $this->icon,
            'vertical' => $this->vertical,
            'sort' => $this->sort,
        ];

        return $this->admin ? $base + [
            'parent_uuid' => $this->parentUuid,
            'is_active' => $this->is_active,
            'commission_bps_default' => $this->commission_bps_default,
            'updated_at' => $this->updated_at?->toIso8601ZuluString(),
        ] : $base;
    }
}
