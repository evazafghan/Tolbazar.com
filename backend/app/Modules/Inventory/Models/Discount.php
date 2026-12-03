<?php

namespace App\Modules\Inventory\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;

/**
 * Vendor-funded price promotion. `value`: basis points for percent (1500 = 15%),
 * minor units for fixed.
 *
 * @property string $scope business|store|category|product|variant
 * @property ?int $scope_id
 */
final class Discount extends Model
{
    use HasPublicUuid;

    public const SCOPES = ['business', 'store', 'category', 'product', 'variant'];

    protected $guarded = ['id', 'uuid', 'business_id', 'uses_count'];

    protected $hidden = ['id', 'business_id', 'scope_id'];

    protected function casts(): array
    {
        return [
            'name' => 'array', 'value' => 'integer', 'max_uses' => 'integer', 'uses_count' => 'integer',
            'is_active' => 'boolean', 'starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime',
        ];
    }
}
