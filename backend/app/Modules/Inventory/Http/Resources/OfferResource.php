<?php

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Contracts\PriceQuote;
use App\Modules\Inventory\Models\StoreProduct;
use App\Modules\Shared\Support\MoneyPresenter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Vendor view of an offer with stock.
 *
 * @mixin StoreProduct
 */
final class OfferResource extends JsonResource
{
    /** @var array<int,array{variant:array,product:array}> */
    public static array $refs = [];

    /** @var array<int,PriceQuote> */
    public static array $quotes = [];

    public function toArray(Request $request): array
    {
        $inv = $this->inventory;
        $q = self::$quotes[$this->id] ?? null;

        return [
            'uuid' => $this->uuid,
            'product_uuid' => self::$refs[$this->id]['product_uuid'] ?? null,
            'variant_uuid' => self::$refs[$this->id]['variant_uuid'] ?? null,
            'sku' => self::$refs[$this->id]['sku'] ?? null,
            'product_status' => self::$refs[$this->id]['product_status'] ?? null,
            'price' => MoneyPresenter::present($this->price_amount, $this->currency),
            'compare_at' => MoneyPresenter::present($this->compare_at_amount, $this->currency),
            'current_price' => $q ? MoneyPresenter::present($q->amount, $q->currency) : null,
            'active_discount_uuid' => $q?->discountUuid,
            'is_active' => $this->is_active,
            'max_per_order' => $this->max_per_order,
            'inventory' => $inv ? [
                'track_stock' => $inv->track_stock,
                'on_hand' => $inv->on_hand,
                'reserved' => $inv->reserved,
                'available' => $inv->available(),
                'low_stock_threshold' => $inv->low_stock_threshold,
                'is_low' => $inv->track_stock && $inv->available() <= $inv->low_stock_threshold,
                'version' => $inv->version,
            ] : null,
            'updated_at' => $this->updated_at?->toIso8601ZuluString(),
        ];
    }
}
