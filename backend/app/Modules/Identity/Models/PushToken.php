<?php

namespace App\Modules\Identity\Models;

use Illuminate\Database\Eloquent\Model;

final class PushToken extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['id', 'user_id', 'device_session_id', 'fcm_token'];
}
