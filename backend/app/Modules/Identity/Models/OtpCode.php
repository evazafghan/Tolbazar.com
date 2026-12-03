<?php

namespace App\Modules\Identity\Models;

use Illuminate\Database\Eloquent\Model;

final class OtpCode extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $hidden = ['code_hash'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'immutable_datetime',
            'consumed_at' => 'immutable_datetime',
            'invalidated_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }
}
