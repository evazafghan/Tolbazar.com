<?php

namespace App\Modules\Identity\Models;

use Illuminate\Database\Eloquent\Model;

final class UserProfile extends Model
{
    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $fillable = ['gender', 'birth_year'];

    protected $hidden = ['user_id'];

    protected function casts(): array
    {
        return ['preferences' => 'array', 'birth_year' => 'integer', 'seller_verified_at' => 'immutable_datetime'];
    }
}
