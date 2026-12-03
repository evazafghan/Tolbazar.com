<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Http\Resources\DeviceSessionResource;
use App\Modules\Identity\Services\TokenIssuer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Str;

final class SessionController
{
    /** Devices currently signed in to my account. */
    public function index(Request $request): AnonymousResourceCollection
    {
        return DeviceSessionResource::collection(
            $request->user()->deviceSessions()->whereNull('revoked_at')->where('expires_at', '>', now())
                ->with('token')->orderByDesc('id')->get()
        );
    }

    /** Sign out one of my devices. Another user's session uuid returns 404. */
    public function destroy(Request $request, string $session, TokenIssuer $tokens): JsonResponse
    {
        $s = $request->user()->deviceSessions()->whereNull('revoked_at')
            ->where('uuid', Str::isUuid($session) ? $session : null)->firstOrFail();
        $tokens->revoke($s, 'revoked_by_user');

        return response()->json(null, 204);
    }
}
