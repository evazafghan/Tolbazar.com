<?php

namespace App\Modules\Shared\Audit;

use Illuminate\Database\Eloquent\Model;

/** Read model for the append-only audit trail. Write through {@see Audit::record()}. */
final class AuditLog extends Model
{
    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['before' => 'array', 'after' => 'array', 'created_at' => 'immutable_datetime'];
    }
}
