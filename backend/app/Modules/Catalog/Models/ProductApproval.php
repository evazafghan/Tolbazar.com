<?php

namespace App\Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Model;

/** Append-only review history (DB trigger blocks updates). */
final class ProductApproval extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $hidden = ['id', 'product_id', 'actor_id'];

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime'];
    }
}
