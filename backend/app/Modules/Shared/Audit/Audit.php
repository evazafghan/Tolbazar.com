<?php

namespace App\Modules\Shared\Audit;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Writes audit entries. Sensitive keys are redacted before storage.
 */
final class Audit
{
    private const REDACT = ['password', 'two_factor_secret', 'token', 'code', 'code_hash', 'remember_token', 'otp', 'secret'];

    public static function record(
        string $action,
        ?Model $subject = null,
        array $before = [],
        array $after = [],
        ?Authenticatable $actor = null,
        ?string $actorRole = null,
    ): void {
        $request = request();
        $actor ??= $request?->user();

        DB::table('audit_logs')->insert([
            'actor_id' => $actor?->getAuthIdentifier(),
            'actor_role' => $actorRole,
            'action' => $action,
            'subject_type' => $subject ? $subject->getMorphClass() : null,
            'subject_id' => $subject?->getKey(),
            'before' => $before ? json_encode(self::redact($before)) : null,
            'after' => $after ? json_encode(self::redact($after)) : null,
            'ip' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 500) : null,
            'request_id' => $request?->attributes->get('request_id'),
        ]);
    }

    public static function redact(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = self::redact($value);
            } elseif (in_array(strtolower((string) $key), self::REDACT, true)) {
                $data[$key] = '[redacted]';
            }
        }

        return $data;
    }
}
