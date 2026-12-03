<?php

namespace App\Modules\Vendor\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $business_id
 * @property int $user_id
 * @property string $role owner|manager|staff
 * @property string $status invited|active|declined|removed
 */
final class BusinessMember extends Model
{
    use HasPublicUuid;

    public const OWNER = 'owner';

    public const MANAGER = 'manager';

    public const STAFF = 'staff';

    protected $guarded = ['id', 'uuid'];

    protected $hidden = ['id', 'business_id', 'user_id', 'invited_by'];

    protected function casts(): array
    {
        return ['joined_at' => 'immutable_datetime'];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
