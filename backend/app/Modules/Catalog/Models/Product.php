<?php

namespace App\Modules\Catalog\Models;

use App\Modules\Shared\Casts\JsonObject;
use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A product of one business. Customers see it only when `approved` (and offered by an
 * active store, see Inventory). Content edits to an approved product send it back to review.
 *
 * @property int $id
 * @property int $business_id
 * @property int $category_id
 * @property string $status
 */
final class Product extends Model
{
    use HasPublicUuid, SoftDeletes;

    public const DRAFT = 'draft';

    public const PENDING_REVIEW = 'pending_review';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    public const ARCHIVED = 'archived';

    public const CONDITIONS = ['new', 'used', 'refurbished'];

    /** Fields whose change on an approved product requires a new review. */
    public const REVIEWED_FIELDS = ['name', 'description', 'category_id', 'brand', 'condition', 'attributes'];

    protected $guarded = ['id', 'uuid', 'business_id', 'status', 'status_reason', 'submitted_at', 'approved_at', 'search_tsv'];

    protected $hidden = ['id', 'business_id', 'category_id', 'search_tsv'];

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'description' => 'array',
            'attributes' => JsonObject::class,
            'has_variants' => 'boolean',
            'submitted_at' => 'immutable_datetime',
            'approved_at' => 'immutable_datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderByDesc('is_default')->orderBy('id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort')->orderBy('id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(ProductApproval::class)->orderBy('id');
    }
}
