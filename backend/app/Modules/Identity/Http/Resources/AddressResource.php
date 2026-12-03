<?php

namespace App\Modules\Identity\Http\Resources;

use App\Modules\Geography\Contracts\GeoDirectory;
use App\Modules\Identity\Models\UserAddress;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin UserAddress */
final class AddressResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'label' => $this->label,
            'recipient_name' => $this->recipient_name,
            'recipient_phone' => $this->recipient_phone,
            'province' => app(GeoDirectory::class)->provinceById($this->province_id)?->toPublicArray(),
            'landmark' => $this->landmark,
            'address_line' => $this->address_line,
            'location' => ['lat' => round((float) $this->lat, 7), 'lng' => round((float) $this->lng, 7)],
            'is_default' => $this->is_default,
            'created_at' => $this->created_at?->toIso8601ZuluString(),
            'updated_at' => $this->updated_at?->toIso8601ZuluString(),
        ];
    }
}
