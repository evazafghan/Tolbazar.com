<?php

namespace App\Modules\Identity\Services;

use App\Modules\Identity\Models\User;
use App\Modules\Shared\Errors\ProblemException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * Password + TOTP login for staff apps (admin). The password step returns a short-lived
 * challenge; the TOTP step redeems it. Challenges and used TOTP time-steps live in cache.
 */
final class TwoFactorService
{
    public function __construct(private readonly Google2FA $google2fa) {}

    public function createChallenge(User $user, string $app, array $device): array
    {
        $ttl = (int) config('tolbazar.two_factor.challenge_ttl_seconds');
        $id = (string) Str::uuid7();
        Cache::put($this->key($id), ['user_id' => $user->id, 'app' => $app, 'device' => $device, 'attempts' => 0], $ttl);

        return ['challenge_id' => $id, 'method' => 'totp', 'expires_in' => $ttl];
    }

    /** @return array{user:User, app:string, device:array} */
    public function redeem(string $challengeId, string $code): array
    {
        $key = $this->key($challengeId);
        $challenge = Str::isUuid($challengeId) ? Cache::get($key) : null;
        if (! is_array($challenge)) {
            throw ProblemException::make(422, 'CHALLENGE_EXPIRED');
        }

        $max = (int) config('tolbazar.two_factor.max_attempts');
        $challenge['attempts']++;
        if ($challenge['attempts'] > $max) {
            Cache::forget($key);
            throw ProblemException::make(429, 'TWO_FACTOR_ATTEMPTS_EXCEEDED');
        }
        Cache::put($key, $challenge, (int) config('tolbazar.two_factor.challenge_ttl_seconds'));

        $user = User::query()->find($challenge['user_id']);
        if (! $user || ! $user->hasTwoFactor()) {
            Cache::forget($key);
            throw ProblemException::make(422, 'CHALLENGE_EXPIRED');
        }

        // Reject a code from a time-step already used by this user (replay protection).
        $usedKey = 'totp-last-step:'.$user->id;
        $timestamp = $this->google2fa->verifyKeyNewer($user->two_factor_secret, $code, Cache::get($usedKey), 1);
        if ($timestamp === false) {
            throw ProblemException::make(422, 'TWO_FACTOR_INVALID', ['attempts_remaining' => max(0, $max - $challenge['attempts'])]);
        }

        Cache::put($usedKey, $timestamp === true ? $this->google2fa->getTimestamp() : $timestamp, 300);
        Cache::forget($key);

        return ['user' => $user, 'app' => $challenge['app'], 'device' => $challenge['device']];
    }

    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey(32);
    }

    public function provisioningUri(User $user, string $secret): string
    {
        return $this->google2fa->getQRCodeUrl('TolBazar', $user->email ?? $user->phone ?? $user->uuid, $secret);
    }

    private function key(string $id): string
    {
        return '2fa-challenge:'.$id;
    }
}
