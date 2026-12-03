<?php

namespace App\Modules\Identity\Http\Resources;

use App\Modules\Identity\Models\DeviceSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin DeviceSession */
final class DeviceSessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'app' => $this->app,
            'device_name' => $this->device_name,
            'platform' => $this->platform,
            'last_used_at' => $this->token?->last_used_at?->toIso8601ZuluString(),
            'created_at' => $this->created_at?->toIso8601ZuluString(),
            'expires_at' => $this->expires_at?->toIso8601ZuluString(),
            'is_current' => $this->token_id !== null && $this->token_id === $request->user()?->currentAccessToken()?->id,
        ];
    }
}
