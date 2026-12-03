<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Http\Resources\UserResource;
use App\Modules\Identity\Models\DeviceSession;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\OtpService;
use App\Modules\Identity\Services\TokenIssuer;
use App\Modules\Identity\Services\TwoFactorService;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Outbox\Outbox;
use App\Modules\Shared\Support\PhoneNumber;
use App\Modules\Shared\Validation\AfghanMobile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;

final class AuthController
{
    public function __construct(
        private readonly OtpService $otp,
        private readonly TokenIssuer $tokens,
        private readonly TwoFactorService $twoFactor,
    ) {}

    /**
     * Request a login code by SMS.
     *
     * The response is identical whether or not the phone is registered.
     * `register` is accepted as an alias of `login`: verifying a code for a new
     * phone creates the account.
     *
     * @unauthenticated
     */
    public function requestOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:32', new AfghanMobile],
            'purpose' => ['sometimes', 'string', Rule::in(['login', 'register'])],
        ]);

        $result = $this->otp->issue(PhoneNumber::normalize($data['phone']), OtpService::PURPOSE_LOGIN, $request->ip());

        return response()->json(['data' => $result], 202);
    }

    /**
     * Verify a login code and receive an API token for this device.
     *
     * @unauthenticated
     */
    public function verifyOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:32', new AfghanMobile],
            'code' => ['required', 'string', 'regex:/^\d{4,8}$/'],
            ...self::deviceRules(TokenIssuer::appsUsing('otp')),
        ]);
        $phone = PhoneNumber::normalize($data['phone']);

        $this->otp->verify($phone, OtpService::PURPOSE_LOGIN, $data['code'], $request->ip());

        [$user, $isNew] = DB::transaction(function () use ($phone, $request) {
            DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', ['user-phone:'.$phone]);
            $user = User::query()->where('phone', $phone)->first();
            if ($user) {
                if ($user->phone_verified_at === null) {
                    $user->forceFill(['phone_verified_at' => now()])->save();
                }

                return [$user, false];
            }

            $user = new User(['phone' => $phone, 'locale' => $request->attributes->get('locale_tag', 'ps-AF')]);
            $user->forceFill(['phone_verified_at' => now()])->save();
            $user->profile()->create();
            $user->assignRole('customer');
            Outbox::record('identity.user_registered', 'user', $user->uuid, ['user_uuid' => $user->uuid, 'locale' => $user->locale]);
            Audit::record('user.registered', $user, actor: $user);

            return [$user, true];
        });

        $issued = $this->tokens->issue($user, $data['device']['app'], $data['device'], $request, 'otp');

        return response()->json(['data' => [
            'token' => $issued['token'],
            'token_type' => 'Bearer',
            'expires_at' => $issued['session']->expires_at->toIso8601ZuluString(),
            'is_new_user' => $isNew,
            'user' => new UserResource($user->load('profile', 'roles')),
        ]], $isNew ? 201 : 200);
    }

    /**
     * Password login, step 1 (admin and vendor apps). Returns a second-factor challenge:
     * `method` is `totp` (authenticator app) or `sms` (a code is sent to the account's phone).
     *
     * @unauthenticated
     */
    public function passwordLogin(Request $request): JsonResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:254'],
            'password' => ['required', 'string', 'max:200'],
            ...self::deviceRules(TokenIssuer::appsUsing('password')),
        ]);

        $limiterKey = 'password-login:'.sha1(mb_strtolower($data['login']).'|'.$request->ip());
        $max = (int) config('tolbazar.two_factor.max_password_attempts_per_hour');
        if (RateLimiter::tooManyAttempts($limiterKey, $max)) {
            $retry = RateLimiter::availableIn($limiterKey);
            throw ProblemException::make(429, 'RATE_LIMITED', ['retry_after' => $retry], ['Retry-After' => (string) $retry]);
        }

        $phone = PhoneNumber::normalize($data['login']);
        $user = User::query()
            ->when($phone, fn ($q) => $q->where('phone', $phone), fn ($q) => $q->where('email', $data['login']))
            ->first();

        // Hash even when the user doesn't exist, so response time doesn't reveal accounts.
        $valid = $user?->password
            ? Hash::check($data['password'], $user->password)
            : (Hash::check($data['password'], Hash::make('timing-equalizer')) && false);

        $app = $data['device']['app'];
        $roleOk = $user !== null && (! isset(TokenIssuer::appConfig($app)['requires_role_prefix']) || $user->isAdmin());

        if (! $valid || ! $roleOk) {
            RateLimiter::hit($limiterKey, 3600);
            Audit::record('auth.password_failed', $user, after: ['app' => $app]);
            throw ProblemException::make(401, 'INVALID_CREDENTIALS');
        }
        RateLimiter::clear($limiterKey);

        $this->tokens->assertCanUseApp($user, $app, 'password');

        return response()->json(['data' => $this->twoFactor->createChallenge($user, $app, $data['device'], $request->ip())]);
    }

    /**
     * Password login, step 2: redeem the challenge with the TOTP or SMS code.
     *
     * @unauthenticated
     */
    public function verifyTwoFactor(Request $request): JsonResponse
    {
        $data = $request->validate([
            'challenge_id' => ['required', 'string', 'max:64'],
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
        ]);

        $c = $this->twoFactor->redeem($data['challenge_id'], $data['code'], $request->ip());
        $issued = $this->tokens->issue($c['user'], $c['app'], $c['device'], $request, 'password');

        return response()->json(['data' => [
            'token' => $issued['token'],
            'token_type' => 'Bearer',
            'expires_at' => $issued['session']->expires_at->toIso8601ZuluString(),
            'is_new_user' => false,
            'user' => new UserResource($c['user']->load('profile', 'roles')),
        ]]);
    }

    /** Revoke the token used for this request. */
    public function logout(Request $request): JsonResponse
    {
        $session = DeviceSession::query()->where('token_id', $request->user()->currentAccessToken()->id)->first();
        if ($session) {
            $this->tokens->revoke($session, 'logout');
        } else {
            $request->user()->currentAccessToken()->delete();
        }

        return response()->json(null, 204);
    }

    /** Revoke every session of this user, including the current one. */
    public function logoutAll(Request $request): JsonResponse
    {
        $request->user()->deviceSessions()->whereNull('revoked_at')->get()
            ->each(fn (DeviceSession $s) => $this->tokens->revoke($s, 'logout_all'));
        $request->user()->tokens()->delete();

        return response()->json(null, 204);
    }

    /** @param list<string> $apps */
    public static function deviceRules(array $apps): array
    {
        return [
            'device' => ['required', 'array'],
            'device.app' => ['required', 'string', Rule::in($apps)],
            'device.name' => ['nullable', 'string', 'max:100'],
            'device.platform' => ['nullable', 'string', Rule::in(['android', 'ios', 'web'])],
        ];
    }
}
