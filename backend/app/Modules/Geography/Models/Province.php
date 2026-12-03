<?php

namespace App\Modules\Geography\Models;

use Illuminate\Database\Eloquent\Model;

final class Province extends Model
{
    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['name' => 'array', 'is_active' => 'boolean'];
    }
}
