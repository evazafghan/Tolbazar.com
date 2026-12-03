<?php

namespace App\Modules\Inventory\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * An offer: a product variant sold at a store.
 *
 * @property int $id
 * @property int $business_id
 * @property int $store_id
 * @property int $product_id
 * @property int $variant_id
 * @property int $price_amount minor units
 */
final class StoreProduct extends Model
{
    use HasPublicUuid;

    protected $guarded = ['id', 'uuid', 'business_id', 'store_id', 'product_id', 'variant_id'];

    protected $hidden = ['id', 'business_id', 'store_id', 'product_id', 'variant_id'];

    protected function casts(): array
    {
        return ['price_amount' => 'integer', 'compare_at_amount' => 'integer', 'is_active' => 'boolean', 'max_per_order' => 'integer'];
    }

    public function inventory(): HasOne
    {
        return $this->hasOne(Inventory::class);
    }
}
