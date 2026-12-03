<?php

namespace App\Modules\Vendor\Models;

use App\Modules\Shared\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $uuid
 * @property string $status
 * @property int $owner_user_id
 */
final class Business extends Model
{
    use HasPublicUuid;

    public const DRAFT = 'draft';

    public const PENDING_REVIEW = 'pending_review';

    public const APPROVED = 'approved';

    public const SUSPENDED = 'suspended';

    public const REJECTED = 'rejected';

    /** Allowed status transitions: from => [to => who] */
    public const TRANSITIONS = [
        self::DRAFT => [self::PENDING_REVIEW => 'owner'],
        self::REJECTED => [self::PENDING_REVIEW => 'owner'],
        self::PENDING_REVIEW => [self::APPROVED => 'admin', self::REJECTED => 'admin'],
        self::APPROVED => [self::SUSPENDED => 'admin'],
        self::SUSPENDED => [self::APPROVED => 'admin'],
    ];

    protected $fillable = ['legal_name', 'display_name', 'type', 'licence_number', 'tax_number', 'phone', 'email', 'province_id', 'address_text'];

    protected $hidden = ['id', 'owner_user_id', 'approved_by', 'province_id', 'tax_number'];

    protected function casts(): array
    {
        return [
            'display_name' => 'array',
            'tax_number' => 'encrypted',
            'submitted_at' => 'immutable_datetime',
            'approved_at' => 'immutable_datetime',
        ];
    }

    public function canTransitionTo(string $to, string $actor): bool
    {
        return (self::TRANSITIONS[$this->status][$to] ?? null) === $actor;
    }

    /** Legal identity can only change before approval; afterwards it needs a new review. */
    public function legalFieldsLocked(): bool
    {
        return in_array($this->status, [self::PENDING_REVIEW, self::APPROVED, self::SUSPENDED], true);
    }

    public function members(): HasMany
    {
        return $this->hasMany(BusinessMember::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(BusinessDocument::class);
    }

    public function stores(): HasMany
    {
        return $this->hasMany(Store::class);
    }
}
