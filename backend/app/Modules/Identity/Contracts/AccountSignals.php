<?php

namespace App\Modules\Identity\Contracts;

use Illuminate\Http\Request;

/**
 * Account and sign-in facts other modules use for fraud signals (e.g. shill bidding in Auctions).
 * Read-only; never used to identify a person outside the platform.
 */
interface AccountSignals
{
    /** The device session behind the request's token: [id, ip], or null for a token without one. */
    public function currentSession(Request $request): ?array;

    public function accountCreatedAt(int $userId): ?\DateTimeInterface;

    /**
     * Reasons two accounts look linked: 'shared_ip' (a sign-in from the same IP within $days),
     * 'shared_session_ip' (the IP of $session matches one of $otherUserId's sessions). Empty when unrelated.
     *
     * @return list<string>
     */
    public function linkReasons(int $userId, int $otherUserId, ?string $currentIp, int $days): array;
}
