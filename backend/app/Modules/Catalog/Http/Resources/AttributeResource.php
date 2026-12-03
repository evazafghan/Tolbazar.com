<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\ProductAttribute;
use App\Modules\Shared\Support\Translations;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ProductAttribute */
final class AttributeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'code' => $this->code,
            'name' => Translations::present($this->name, $request),
            'type' => $this->type,
            'unit' => $this->unit,
            'options' => $this->options === null ? null : array_map(fn ($o) => [
                'value' => (string) $o['value'],
                'label' => Translations::present($o['label'] ?? null, $request),
            ], $this->options),
            'is_filterable' => $this->is_filterable,
            'is_required' => $this->is_required,
            'sort' => $this->sort,
        ];
    }
}
