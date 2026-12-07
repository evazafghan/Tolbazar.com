<?php

namespace App\Modules\Delivery\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;

final class DriverDocument extends Model
{
    use HasPublicUuid;

    protected $table = 'driver_documents';

    protected $guarded = ['id', 'uuid'];

    protected $hidden = ['id', 'driver_id', 'disk', 'path', 'sha256'];

    protected function casts(): array
    {
        return ['size_bytes' => 'integer'];
    }
}
