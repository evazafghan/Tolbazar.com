<?php

namespace App\Modules\Catalog\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;

/** @property array $variants size => {format => path} */
final class ProductImage extends Model
{
    use HasPublicUuid;

    protected $guarded = ['id', 'uuid'];

    protected $hidden = ['id', 'product_id', 'variant_id', 'disk', 'path', 'sha256'];

    protected function casts(): array
    {
        return ['variants' => 'array', 'alt' => 'array', 'sort' => 'integer', 'width' => 'integer', 'height' => 'integer'];
    }
}
