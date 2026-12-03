<?php

namespace App\Modules\Catalog\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property ?int $parent_id
 * @property string $slug
 * @property array $name
 * @property bool $is_active
 */
final class Category extends Model
{
    use HasPublicUuid;

    public const VERTICALS = ['general', 'real_estate', 'vehicles', 'handicrafts', 'food', 'grocery'];

    public const MAX_DEPTH = 3;

    protected $guarded = ['id', 'uuid'];

    protected $hidden = ['id', 'parent_id'];

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'description' => 'array',
            'is_active' => 'boolean',
            'sort' => 'integer',
            'commission_bps_default' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort')->orderBy('id');
    }

    public function attributeDefinitions(): HasMany
    {
        return $this->hasMany(ProductAttribute::class)->orderBy('sort')->orderBy('id');
    }

    /** Ids from the root down to this category. @return list<int> */
    public function pathIds(): array
    {
        $ids = [];
        $node = $this;
        while ($node !== null && count($ids) <= self::MAX_DEPTH + 1) {
            array_unshift($ids, $node->id);
            $node = $node->parent_id ? self::query()->find($node->parent_id) : null;
        }

        return $ids;
    }
}
