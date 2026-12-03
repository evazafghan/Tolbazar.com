<?php

namespace App\Modules\Vendor\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class StoreStaff extends Model
{
    protected $table = 'store_staff';

    public $incrementing = false;

    protected $primaryKey = null;

    protected $guarded = [];

    public function member(): BelongsTo
    {
        return $this->belongsTo(BusinessMember::class, 'member_id');
    }
}
