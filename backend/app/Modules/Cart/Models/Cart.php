<?php

namespace App\Modules\Cart\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;

/** @property int $id @property ?int $user_id */
final class Cart extends Model
{
    use HasPublicUuid;

    protected $guarded = ['id', 'uuid'];

    protected $hidden = ['id', 'user_id', 'token_hash'];
}
