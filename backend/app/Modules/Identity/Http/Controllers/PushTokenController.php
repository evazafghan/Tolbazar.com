<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Models\DeviceSession;
use App\Modules\Identity\Models\PushToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PushTokenController
{
    /**
     * Register this device's FCM token. A token previously registered by another
     * account (device changed hands) is moved to the current session.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'min:20', 'max:4096']]);
        $session = DeviceSession::query()->where('token_id', $request->user()->currentAccessToken()->id)->firstOrFail();

        PushToken::query()->updateOrCreate(
            ['fcm_token' => $data['token']],
            ['user_id' => $request->user()->id, 'device_session_id' => $session->id],
        );

        return response()->json(null, 204);
    }
}
