<?php

namespace App\Modules\Delivery\Services;

use App\Modules\Identity\Contracts\AppLoginGuard;
use App\Modules\Shared\Errors\ProblemException;
use Illuminate\Support\Facades\DB;

/**
 * The Driver app is for approved platform drivers and active vendor drivers (DELIVERY_ENGINE.md §6).
 * Applicants apply from the customer app and can sign in here once approved.
 */
final class DriverLoginGuard implements AppLoginGuard
{
    public function check(int $userId, string $app, string $method): void
    {
        if ($app !== 'driver') {
            return;
        }
        $ok = DB::selectOne(
            "SELECT EXISTS (SELECT 1 FROM drivers WHERE user_id = ? AND status IN ('approved','suspended'))
                 OR EXISTS (SELECT 1 FROM vendor_drivers WHERE user_id = ? AND status = 'active') AS ok",
            [$userId, $userId],
        )->ok;
        if (! $ok) {
            throw ProblemException::make(403, 'DRIVER_NOT_APPROVED');
        }
    }
}
