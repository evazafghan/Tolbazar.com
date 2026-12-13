<?php

namespace App\Modules\Identity\Http\Resources;

use App\Modules\Identity\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
final class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $profile = $this->profile;

        return [
            'uuid' => $this->uuid,
            'phone' => $this->phone,
            'phone_verified_at' => $this->phone_verified_at?->toIso8601ZuluString(),
            'email' => $this->email,
            'name' => $this->name,
            'locale' => $this->locale,
            'status' => $this->status,
            // Whether a password is set (vendor owners and managers sign in with one); never the hash.
            'has_password' => $this->password !== null,
            'roles' => $this->getRoleNames()->values(),
            'profile' => [
                'gender' => $profile?->gender,
                'birth_year' => $profile?->birth_year,
            ],
            'created_at' => $this->created_at?->toIso8601ZuluString(),
        ];
    }
}
