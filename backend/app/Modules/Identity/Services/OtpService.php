<?php

namespace App\Modules\Identity\Services;

use App\Modules\Identity\Models\OtpCode;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Shared\Sms\SendSmsJob;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

/**
 * One-time codes sent by SMS.
 *
 * - Only an HMAC of the code is stored (keyed with APP_KEY, bound to phone + purpose).
 * - A new code invalidates earlier unused codes for the same phone + purpose.
 * - Limits: resend cooldown, per-phone hourly cap (DB), per-IP hourly cap (rate limiter),
 *   max verification attempts per code. Attempts are counted even when verification fails.
 */
final class OtpService
{
    public const PURPOSE_LOGIN = 'login';

    public const PURPOSE_CHANGE_PHONE = 'change_phone';

    public const PURPOSE_TWO_FACTOR = 'two_factor';

    /** @return array{expires_in:int, resend_after:int} */
    public function issue(string $phone, string $purpose, ?string $ip, ?int $userId = null): array
    {
        $cfg = config('tolbazar.otp');
        $now = CarbonImmutable::now();

        $ipKey = 'otp-request-ip:'.$ip;
        if ($ip !== null && RateLimiter::tooManyAttempts($ipKey, $cfg['max_per_ip_per_hour'])) {
            throw $this->tooMany('OTP_LIMIT_REACHED', RateLimiter::availableIn($ipKey));
        }

        $code = DB::transaction(function () use ($phone, $purpose, $ip, $userId, $cfg, $now) {
            // Serialize concurrent requests for the same phone so limits can't be raced.
            DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', ['otp:'.$phone]);

            $latest = OtpCode::query()->where('phone', $phone)->where('purpose', $purpose)->latest('id')->first();
            if ($latest && $latest->created_at->addSeconds($cfg['resend_cooldown_seconds'])->isFuture()) {
                throw $this->tooMany('OTP_RESEND_TOO_SOON', (int) ceil($now->diffInSeconds($latest->created_at->addSeconds($cfg['resend_cooldown_seconds']))));
            }

            $lastHour = OtpCode::query()->where('phone', $phone)->where('created_at', '>', $now->subHour())->count();
            if ($lastHour >= $cfg['max_per_phone_per_hour']) {
                throw $this->tooMany('OTP_LIMIT_REACHED', 3600);
            }

            OtpCode::query()->where('phone', $phone)->where('purpose', $purpose)
                ->whereNull('consumed_at')->whereNull('invalidated_at')
                ->update(['invalidated_at' => $now]);

            $code = str_pad((string) random_int(0, 10 ** $cfg['length'] - 1), $cfg['length'], '0', STR_PAD_LEFT);
            OtpCode::query()->create([
                'phone' => $phone,
                'purpose' => $purpose,
                'user_id' => $userId,
                'code_hash' => $this->hash($phone, $purpose, $code),
                'expires_at' => $now->addSeconds($cfg['ttl_seconds']),
                'ip' => $ip,
            ]);

            return $code;
        });

        if ($ip !== null) {
            RateLimiter::hit($ipKey, 3600);
        }

        // Queued after commit; the message is localized to the request language.
        SendSmsJob::dispatch($phone, __('identity.otp_sms', ['code' => $code, 'minutes' => intdiv($cfg['ttl_seconds'], 60)]));

        return ['expires_in' => $cfg['ttl_seconds'], 'resend_after' => $cfg['resend_cooldown_seconds']];
    }

    /**
     * Verifies and consumes a code. Throws a ProblemException on any failure.
     * Returns the otp row (for its user_id on change_phone).
     */
    public function verify(string $phone, string $purpose, string $code, ?string $ip, ?int $userId = null): OtpCode
    {
        $cfg = config('tolbazar.otp');
        $ipKey = 'otp-verify-ip:'.$ip;
        if ($ip !== null) {
            if (RateLimiter::tooManyAttempts($ipKey, $cfg['max_verify_per_ip_per_hour'])) {
                throw $this->tooMany('RATE_LIMITED', RateLimiter::availableIn($ipKey));
            }
            RateLimiter::hit($ipKey, 3600);
        }

        // The transaction commits the attempt counter before we report a failure.
        [$outcome, $otp] = DB::transaction(function () use ($phone, $purpose, $code, $cfg, $userId) {
            /** @var OtpCode|null $otp */
            $otp = OtpCode::query()->where('phone', $phone)->where('purpose', $purpose)
                ->whereNull('consumed_at')->whereNull('invalidated_at')
                ->when($userId !== null, fn ($q) => $q->where('user_id', $userId))
                ->latest('id')->lockForUpdate()->first();

            if ($otp === null) {
                return ['OTP_INVALID', null];
            }
            if ($otp->expires_at->isPast()) {
                return ['OTP_EXPIRED', $otp];
            }
            if ($otp->attempts >= $cfg['max_attempts']) {
                return ['OTP_ATTEMPTS_EXCEEDED', $otp];
            }

            $otp->increment('attempts');

            if (! hash_equals($otp->code_hash, $this->hash($phone, $purpose, $code))) {
                if ($otp->attempts >= $cfg['max_attempts']) {
                    $otp->forceFill(['invalidated_at' => now()])->save();

                    return ['OTP_ATTEMPTS_EXCEEDED', $otp];
                }

                return ['OTP_INVALID', $otp];
            }

            $otp->forceFill(['consumed_at' => now()])->save();

            return ['OK', $otp];
        });

        return match ($outcome) {
            'OK' => $otp,
            'OTP_ATTEMPTS_EXCEEDED' => throw ProblemException::make(429, 'OTP_ATTEMPTS_EXCEEDED'),
            'OTP_INVALID' => throw ProblemException::make(422, 'OTP_INVALID', $otp
                ? ['attempts_remaining' => max(0, $cfg['max_attempts'] - $otp->attempts)]
                : []),
            default => throw ProblemException::make(422, $outcome),
        };
    }

    private function hash(string $phone, string $purpose, string $code): string
    {
        return hash_hmac('sha256', $phone.'|'.$purpose.'|'.$code, (string) config('app.key'));
    }

    private function tooMany(string $code, int $retryAfter): ProblemException
    {
        $retryAfter = max(1, $retryAfter);

        return ProblemException::make(429, $code, ['retry_after' => $retryAfter], ['Retry-After' => (string) $retryAfter]);
    }
}
