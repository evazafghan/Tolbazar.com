<?php

namespace App\Modules\Delivery\Services;

use App\Modules\Shared\Errors\ProblemException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class Couriers
{
    public function forUser(int $userId): Courier
    {
        $driver = DB::selectOne('SELECT * FROM drivers WHERE user_id = ?', [$userId]);
        $vendor = DB::select("SELECT * FROM vendor_drivers WHERE user_id = ? AND status = 'active' ORDER BY id", [$userId]);

        return new Courier($userId, $driver, $vendor);
    }

    public function fromRequest(Request $request): Courier
    {
        return $this->forUser((int) $request->user()->getAuthIdentifier());
    }

    /** Platform-only endpoints (availability, offers, earnings): vendor drivers get 403 PLATFORM_DRIVER_ONLY. */
    public function platform(Request $request, bool $approved = true): object
    {
        $c = $this->fromRequest($request);
        if ($c->driver === null) {
            throw ProblemException::make(403, 'PLATFORM_DRIVER_ONLY');
        }
        if ($approved && $c->driver->status !== 'approved') {
            throw ProblemException::make(403, 'DRIVER_NOT_APPROVED', ['status' => $c->driver->status]);
        }

        return $c->driver;
    }
}
