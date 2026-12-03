<?php

namespace App\Modules\Shared\Outbox;

use Illuminate\Database\Eloquent\Model;

final class OutboxEvent extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'created_at' => 'immutable_datetime',
            'dispatched_at' => 'immutable_datetime',
            'failed_at' => 'immutable_datetime',
        ];
    }
}
