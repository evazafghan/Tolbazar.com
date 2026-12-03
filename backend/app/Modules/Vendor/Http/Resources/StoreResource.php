<?php

namespace App\Modules\Vendor\Http\Resources;

use App\Modules\Geography\Contracts\GeoDirectory;
use App\Modules\Shared\Support\MoneyPresenter;
use App\Modules\Shared\Support\Translations;
use App\Modules\Vendor\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Vendor-side view of a store. @mixin Store */
final class StoreResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'slug' => $this->slug,
            'name' => Translations::present($this->name, $request),
            'description' => Translations::present($this->description, $request),
            'phone' => $this->phone,
            'province' => app(GeoDirectory::class)->provinceById($this->province_id)?->toPublicArray(),
            'address_text' => $this->address_text,
            'location' => ['lat' => round((float) $this->lat, 7), 'lng' => round((float) $this->lng, 7)],
            'status' => $this->status,
            'supports_platform_delivery' => $this->supports_platform_delivery,
            'supports_pickup' => $this->supports_pickup,
            'pickup_instructions' => Translations::present($this->pickup_instructions, $request),
            'vendor_delivery_enabled' => (bool) $this->deliverySettings?->is_enabled,
            'fulfillment_methods' => $this->fulfillmentMethods(),
            'min_order' => MoneyPresenter::present($this->min_order_amount, $this->currency),
            'prep_time_minutes' => $this->prep_time_minutes,
            'hours' => StoreHoursPresenter::present($this->hours),
            'created_at' => $this->created_at?->toIso8601ZuluString(),
            'updated_at' => $this->updated_at?->toIso8601ZuluString(),
        ];
    }
}
