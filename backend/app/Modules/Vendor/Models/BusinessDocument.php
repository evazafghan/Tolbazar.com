<?php

namespace App\Modules\Vendor\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;

final class BusinessDocument extends Model
{
    use HasPublicUuid;

    protected $guarded = ['id', 'uuid'];

    protected $hidden = ['id', 'business_id', 'disk', 'path', 'uploaded_by', 'reviewed_by'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'immutable_datetime'];
    }
}
