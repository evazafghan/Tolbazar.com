<?php

namespace App\Modules\Delivery\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;

final class DeliveryAssignment extends Model
{
    use HasPublicUuid;

    protected $table = 'delivery_assignments';

    protected $guarded = ['id', 'uuid'];

    public $timestamps = false;

    protected function casts(): array
    {
        return ['assigned_at' => 'datetime', 'ended_at' => 'datetime'];
    }
}
