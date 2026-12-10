<?php

namespace App\Modules\Identity\Services;

use App\Modules\Identity\Contracts\AccountSignals;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class DbAccountSignals implements AccountSignals
{
    public function currentSession(Request $request): ?array
    {
        $tokenId = $request->user()?->currentAccessToken()?->id;
        $row = $tokenId ? DB::table('device_sessions')->where('token_id', $tokenId)->first(['id', 'ip']) : null;

        return $row ? ['id' => (int) $row->id, 'ip' => $row->ip] : null;
    }

    public function accountCreatedAt(int $userId): ?\DateTimeInterface
    {
        $t = DB::table('users')->where('id', $userId)->value('created_at');

        return $t ? CarbonImmutable::parse($t) : null;
    }

    public function linkReasons(int $userId, int $otherUserId, ?string $currentIp, int $days): array
    {
        $reasons = [];
        $shared = DB::selectOne('SELECT EXISTS (SELECT 1 FROM device_sessions a JOIN device_sessions b ON a.ip = b.ip
                                  WHERE a.user_id = ? AND b.user_id = ? AND a.ip IS NOT NULL
                                    AND a.created_at > now() - make_interval(days => ?) AND b.created_at > now() - make_interval(days => ?)) AS x',
            [$userId, $otherUserId, $days, $days])->x;
        if ($shared) {
            $reasons[] = 'shared_ip';
        }
        if ($currentIp !== null && DB::table('device_sessions')->where('user_id', $otherUserId)->where('ip', $currentIp)
            ->where('created_at', '>', now()->subDays($days))->exists()) {
            $reasons[] = 'shared_session_ip';
        }

        return array_values(array_unique($reasons));
    }
}
