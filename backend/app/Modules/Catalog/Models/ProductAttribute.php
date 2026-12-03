<?php

namespace App\Modules\Catalog\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $code
 * @property string $type text|number|select|multiselect|bool
 * @property ?array $options list of {value, label{ps,fa,en}}
 */
final class ProductAttribute extends Model
{
    use HasPublicUuid;

    public const TYPES = ['text', 'number', 'select', 'multiselect', 'bool'];

    protected $guarded = ['id', 'uuid'];

    protected $hidden = ['id', 'category_id'];

    protected function casts(): array
    {
        return ['name' => 'array', 'options' => 'array', 'is_filterable' => 'boolean', 'is_required' => 'boolean', 'sort' => 'integer'];
    }

    /** @return list<string> */
    public function optionValues(): array
    {
        return array_values(array_map(fn ($o) => (string) $o['value'], $this->options ?? []));
    }
}
