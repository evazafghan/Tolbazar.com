<?php

namespace App\Modules\Catalog\Models;

use App\Modules\Shared\Casts\JsonObject;
use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property int $id @property int $product_id @property string $sku */
final class ProductVariant extends Model
{
    use HasPublicUuid;

    protected $guarded = ['id', 'uuid', 'product_id'];

    protected $hidden = ['id', 'product_id'];

    protected function casts(): array
    {
        return ['attributes' => JsonObject::class, 'is_default' => 'boolean', 'is_active' => 'boolean', 'weight_grams' => 'integer'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
