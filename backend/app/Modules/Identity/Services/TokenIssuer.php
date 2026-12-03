<?php

namespace App\Modules\Identity\Services;

use App\Modules\Identity\Contracts\AppLoginGuard;
use App\Modules\Identity\Models\DeviceSession;
use App\Modules\Identity\Models\User;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Issues one Sanctum token per device session. The token's single ability and lifetime
 * come from config('tolbazar.apps'), so a customer-app token can never call admin routes.
 */
final class TokenIssuer
{
    /** @return array{token:string, session:DeviceSession} */
    public function issue(User $user, string $app, array $device, Request $request, string $method = 'otp'): array
    {
        $cfg = self::appConfig($app);
        $this->assertCanUseApp($user, $app, $method);

        return DB::transaction(function () use ($user, $app, $cfg, $device, $request) {
            $expiresAt = now()->addMinutes($cfg['ttl_minutes']);
            $new = $user->createToken($app, [$cfg['ability']], $expiresAt);

            $session = DeviceSession::query()->create([
                'user_id' => $user->id,
                'token_id' => $new->accessToken->id,
                'app' => $app,
                'device_name' => isset($device['name']) ? mb_substr((string) $device['name'], 0, 100) : null,
                'platform' => $device['platform'] ?? null,
                'ip' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
                'expires_at' => $expiresAt,
            ]);

            $user->forceFill(['last_login_at' => now()])->saveQuietly();
            Audit::record('auth.login', $user, after: ['app' => $app, 'device_session' => $session->uuid], actor: $user);

            return ['token' => $new->plainTextToken, 'session' => $session];
        });
    }

    public function assertCanUseApp(User $user, string $app, string $method): void
    {
        $cfg = self::appConfig($app);
        if (! in_array($method, $cfg['login'], true)) {
            throw ProblemException::make(422, 'VALIDATION_FAILED', ['errors' => ['device.app' => ['APP_LOGIN_METHOD_MISMATCH']]]);
        }

        if (! $user->isActive()) {
            throw ProblemException::make(403, 'ACCOUNT_SUSPENDED');
        }
        if (isset($cfg['requires_role']) && ! $user->hasRole($cfg['requires_role'])) {
            throw ProblemException::make(403, 'ROLE_REQUIRED', ['required_role' => $cfg['requires_role']]);
        }
        if (isset($cfg['requires_role_prefix']) && ! $user->isAdmin()) {
            throw ProblemException::make(403, 'ROLE_REQUIRED');
        }
        foreach (app()->tagged('identity.login_guards') as $guard) {
            /** @var AppLoginGuard $guard */
            $guard->check($user->id, $app, $method);
        }
    }

    /** Revokes a device session and deletes its token. */
    public function revoke(DeviceSession $session, string $reason = 'logout'): void
    {
        DB::transaction(function () use ($session, $reason) {
            $tokenId = $session->token_id;
            $session->forceFill(['revoked_at' => now(), 'token_id' => null])->save();
            if ($tokenId) {
                DB::table('personal_access_tokens')->where('id', $tokenId)->delete();
            }
            DB::table('push_tokens')->where('device_session_id', $session->id)->delete();
            Audit::record('auth.session_revoked', $session, after: ['reason' => $reason]);
        });
    }

    public static function appConfig(string $app): array
    {
        $cfg = config('tolbazar.apps.'.$app);
        if (! is_array($cfg)) {
            throw ProblemException::make(422, 'VALIDATION_FAILED', ['errors' => ['device.app' => ['APP_UNSUPPORTED']]]);
        }

        return $cfg;
    }

    /** @return list<string> */
    public static function appsUsing(string $login): array
    {
        return array_keys(array_filter(config('tolbazar.apps'), fn ($c) => in_array($login, $c['login'], true)));
    }
}
