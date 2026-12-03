<?php

namespace App\Modules\Identity\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $uuid
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $name
 * @property string $locale
 * @property string $status
 */
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasPublicUuid, HasRoles, SoftDeletes;

    public const STATUS_ACTIVE = 'active';

    protected $fillable = ['phone', 'email', 'name', 'locale'];

    protected $hidden = ['id', 'password', 'two_factor_secret', 'remember_token'];

    protected $attributes = ['locale' => 'ps-AF', 'status' => self::STATUS_ACTIVE];

    /** The users table has no remember_token column (stateless API). */
    protected $rememberTokenName = '';

    protected function casts(): array
    {
        return [
            'phone_verified_at' => 'immutable_datetime',
            'two_factor_confirmed_at' => 'immutable_datetime',
            'last_login_at' => 'immutable_datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE && $this->deleted_at === null;
    }

    public function isAdmin(): bool
    {
        return $this->roles->contains(fn ($r) => str_starts_with($r->name, 'admin_'));
    }

    public function hasTwoFactor(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(UserAddress::class);
    }

    public function deviceSessions(): HasMany
    {
        return $this->hasMany(DeviceSession::class);
    }

    protected static function newFactory()
    {
        return UserFactory::new();
    }
}
