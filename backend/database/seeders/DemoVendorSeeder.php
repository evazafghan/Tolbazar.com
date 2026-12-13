<?php

namespace Database\Seeders;

use App\Modules\Identity\Models\User;
use App\Modules\Vendor\Models\Business;
use App\Modules\Vendor\Models\BusinessMember;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * DEMO DATA, development and end-to-end tests of the vendor website only (VENDOR_WEB.md §5). Run after
 * DemoCatalogSeeder. The owners of the first two demo businesses get the SAME publicly known password below (their
 * second factor is an SMS code, read from the development SMS log); the first business also gets a staff member and
 * an invited manager, who sign in with SMS codes. Anyone who reads this file can sign in as these accounts, so it
 * refuses to run in production.
 *
 *   php artisan db:seed --class=DemoVendorSeeder
 *   owners: 0799000001 and 0799000002 / demo-vendor-password; staff: 0799008001; invited manager: 0799008002
 */
class DemoVendorSeeder extends Seeder
{
    public const PASSWORD = 'demo-vendor-password';

    public const OWNER_PHONES = ['+93799000001', '+93799000002'];

    public const STAFF_PHONE = '+93799008001';

    public const INVITED_MANAGER_PHONE = '+93799008002';

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('DemoVendorSeeder must never run in production.');
        }

        DB::transaction(function () {
            $first = null;
            foreach (self::OWNER_PHONES as $phone) {
                $owner = User::query()->where('phone', $phone)->first();
                $business = $owner ? Business::query()->where('owner_user_id', $owner->id)->where('legal_name', 'like', 'DEMO DATA%')->orderBy('id')->first() : null;
                if (! $owner || ! $business) {
                    throw new RuntimeException('Run DemoCatalogSeeder first: no demo business owned by '.$phone);
                }
                $owner->forceFill(['password' => self::PASSWORD])->save();
                $first ??= $business;
            }

            foreach ([[self::STAFF_PHONE, 'DEMO vendor staff', 'staff', 'active'], [self::INVITED_MANAGER_PHONE, 'DEMO invited manager', 'manager', 'invited']] as [$phone, $name, $role, $status]) {
                $u = User::query()->firstOrCreate(['phone' => $phone], ['name' => $name]);
                if (! $u->hasRole('customer')) {
                    $u->assignRole('customer');
                }
                BusinessMember::query()->firstOrCreate(
                    ['business_id' => $first->id, 'user_id' => $u->id],
                    ['role' => $role, 'status' => $status, 'joined_at' => $status === 'active' ? now() : null],
                );
            }
        });

        $this->command?->warn('DEMO vendor accounts set up with a PUBLIC password. Never use outside development.');
    }
}
