<?php

namespace App\Modules\Vendor\Http\Resources;

use App\Modules\Identity\Contracts\UserSummary;
use App\Modules\Vendor\Models\BusinessMember;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BusinessMember */
final class MemberResource extends JsonResource
{
    public function __construct($resource, private readonly ?UserSummary $user = null)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'role' => $this->role,
            'status' => $this->status,
            'user' => $this->user?->toPublicArray(),
            'joined_at' => $this->joined_at?->toIso8601ZuluString(),
            'created_at' => $this->created_at?->toIso8601ZuluString(),
        ];
    }
}
