<?php

namespace App\Modules\Vendor\Services;

use App\Modules\Identity\Contracts\AppLoginGuard;
use App\Modules\Shared\Errors\ProblemException;
use App\Modules\Vendor\Models\BusinessMember;

/**
 * Business owners and managers may sign in to the vendor apps only with
 * password + second factor (SECURITY_POLICY.md). SMS-code-only sign-in is allowed
 * for staff and for people who have not created a business yet.
 */
final class VendorLoginGuard implements AppLoginGuard
{
    public function check(int $userId, string $app, string $method): void
    {
        if (! in_array($app, ['vendor', 'web_vendor'], true) || $method !== 'otp') {
            return;
        }

        $manages = BusinessMember::query()
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->whereIn('role', [BusinessMember::OWNER, BusinessMember::MANAGER])
            ->exists();

        if ($manages) {
            throw ProblemException::make(403, 'PASSWORD_LOGIN_REQUIRED');
        }
    }
}
