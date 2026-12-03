<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\ProductImage;
use App\Modules\Shared\Media\ImageProcessor;
use App\Modules\Shared\Support\Translations;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ProductImage */
final class ImageResource extends JsonResource
{
    /** @var array<int,string> variant id => uuid */
    public static array $variantUuids = [];

    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'variant_uuid' => $this->variant_id ? (self::$variantUuids[$this->variant_id] ?? null) : null,
            'width' => $this->width,
            'height' => $this->height,
            'alt' => Translations::present($this->alt, $request),
            'sort' => $this->sort,
            'urls' => ImageProcessor::urls($this->disk, $this->variants),
        ];
    }
}
