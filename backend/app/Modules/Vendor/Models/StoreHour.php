<?php

namespace App\Modules\Vendor\Models;

use Illuminate\Database\Eloquent\Model;

final class StoreHour extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_closed' => 'boolean', 'weekday' => 'integer'];
    }
}
