<?php

namespace App\Modules\Vendor\Http\Resources;

use App\Modules\Geography\Contracts\GeoDirectory;
use App\Modules\Shared\Support\MoneyPresenter;
use App\Modules\Shared\Support\Translations;
use App\Modules\Vendor\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Public storefront view: no internal or private business data.
 *
 * @mixin Store
 */
final class StorefrontResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'slug' => $this->slug,
            'name' => Translations::resolve($this->name),
            'description' => Translations::resolve($this->description),
            'business' => ['display_name' => Translations::resolve($this->business->display_name)],
            'phone' => $this->phone,
            'province' => app(GeoDirectory::class)->provinceById($this->province_id)?->toPublicArray(),
            'address_text' => $this->address_text,
            'location' => ['lat' => round((float) $this->lat, 7), 'lng' => round((float) $this->lng, 7)],
            'fulfillment_methods' => $this->fulfillmentMethods(),
            'pickup_instructions' => $this->supports_pickup ? Translations::resolve($this->pickup_instructions) : null,
            'vendor_delivery' => $this->deliverySettings?->is_enabled ? [
                'max_distance_km' => (float) $this->deliverySettings->max_distance_km,
                'delivery_time_min' => $this->deliverySettings->delivery_time_min,
                'delivery_time_max' => $this->deliverySettings->delivery_time_max,
                'free_over' => MoneyPresenter::present($this->deliverySettings->free_over_amount, $this->deliverySettings->currency),
            ] : null,
            'min_order' => MoneyPresenter::present($this->min_order_amount, $this->currency),
            'prep_time_minutes' => $this->prep_time_minutes,
            'hours' => StoreHoursPresenter::present($this->hours),
            'rating' => ['average' => $this->rating_avg !== null ? (float) $this->rating_avg : null, 'count' => $this->rating_count],
        ];
    }
}
