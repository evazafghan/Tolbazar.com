<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Http\Resources\UserResource;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\OtpService;
use App\Modules\Identity\Services\TokenIssuer;
use App\Modules\Shared\Audit\Audit;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Outbox\Outbox;
use App\Modules\Shared\Support\PhoneNumber;
use App\Modules\Shared\Validation\AfghanMobile;
use App\Modules\Shared\Validation\NotAfterThisYear;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

final class MeController
{
    /** The signed-in user's account and profile. */
    public function show(Request $request): UserResource
    {
        return new UserResource($request->user()->load('profile', 'roles'));
    }

    /** Update name, preferred language and optional profile fields. */
    public function update(Request $request): UserResource
    {
        $data = $request->validate([
            'name' => ['sometimes', 'nullable', 'string', 'min:2', 'max:120'],
            'locale' => ['sometimes', 'string', Rule::in(array_keys(config('tolbazar.locales.supported')))],
            'profile' => ['sometimes', 'array'],
            'profile.gender' => ['sometimes', 'nullable', Rule::in(['female', 'male'])],
            'profile.birth_year' => ['sometimes', 'nullable', 'integer', 'min:1900', new NotAfterThisYear],
        ]);

        /** @var User $user */
        $user = $request->user();
        DB::transaction(function () use ($user, $data) {
            $before = $user->only(['name', 'locale']);
            $user->fill(array_intersect_key($data, array_flip(['name', 'locale'])))->save();
            if (isset($data['profile'])) {
                $user->profile()->updateOrCreate([], $data['profile']);
            }
            Audit::record('user.profile_updated', $user, $before, $user->only(['name', 'locale']));
        });

        return new UserResource($user->refresh()->load('profile', 'roles'));
    }

    /** Send a code to a new phone number before changing it. */
    public function requestPhoneChange(Request $request, OtpService $otp): JsonResponse
    {
        $data = $request->validate(['phone' => ['required', 'string', 'max:32', new AfghanMobile]]);
        $phone = PhoneNumber::normalize($data['phone']);
        $this->assertPhoneAvailable($phone, $request->user());

        return response()->json(['data' => $otp->issue($phone, OtpService::PURPOSE_CHANGE_PHONE, $request->ip(), $request->user()->id)], 202);
    }

    /** Confirm the new phone number with the code sent to it. */
    public function confirmPhoneChange(Request $request, OtpService $otp): UserResource
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:32', new AfghanMobile],
            'code' => ['required', 'string', 'regex:/^\d{4,8}$/'],
        ]);
        /** @var User $user */
        $user = $request->user();
        $phone = PhoneNumber::normalize($data['phone']);

        $otp->verify($phone, OtpService::PURPOSE_CHANGE_PHONE, $data['code'], $request->ip(), $user->id);

        DB::transaction(function () use ($user, $phone) {
            DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', ['user-phone:'.$phone]);
            $this->assertPhoneAvailable($phone, $user);
            $old = $user->phone;
            $user->forceFill(['phone' => $phone, 'phone_verified_at' => now()])->save();
            Audit::record('user.phone_changed', $user, ['phone' => $old], ['phone' => $phone]);
            Outbox::record('identity.phone_changed', 'user', $user->uuid, ['user_uuid' => $user->uuid]);
        });

        return new UserResource($user->refresh()->load('profile', 'roles'));
    }

    /**
     * Set or change my password (needed for vendor owner/manager and staff logins).
     * Changing an existing password requires the current one and signs out my other devices.
     */
    public function updatePassword(Request $request, TokenIssuer $tokens): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'current_password' => [$user?->password ? 'required' : 'prohibited', 'string', 'max:200'],
            'password' => ['required', 'string', 'max:200', 'confirmed', Password::min(10)->letters()->numbers()],
        ]);

        if ($user->password && ! Hash::check($data['current_password'], $user->password)) {
            throw ProblemException::make(422, 'VALIDATION_FAILED', ['errors' => ['current_password' => ['PASSWORD_INCORRECT']]]);
        }

        DB::transaction(function () use ($user, $data, $request, $tokens) {
            $hadPassword = $user->password !== null;
            $user->forceFill(['password' => $data['password']])->save();
            if ($hadPassword) {
                $currentTokenId = $request->user()->currentAccessToken()->id;
                $user->deviceSessions()->whereNull('revoked_at')->where(fn ($q) => $q->whereNull('token_id')->orWhere('token_id', '!=', $currentTokenId))
                    ->get()->each(fn ($s) => $tokens->revoke($s, 'password_changed'));
            }
            Audit::record($hadPassword ? 'user.password_changed' : 'user.password_set', $user);
        });

        return response()->json(null, 204);
    }

    private function assertPhoneAvailable(string $phone, User $user): void
    {
        if ($phone === $user->phone) {
            throw ProblemException::make(422, 'VALIDATION_FAILED', ['errors' => ['phone' => ['PHONE_UNCHANGED']]]);
        }
        if (User::query()->where('phone', $phone)->whereKeyNot($user->id)->exists()) {
            throw ProblemException::make(409, 'PHONE_IN_USE');
        }
    }
}
