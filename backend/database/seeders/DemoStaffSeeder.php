<?php

namespace Database\Seeders;

use App\Modules\Identity\Models\User;
use App\Modules\Vendor\Models\Business;
use App\Modules\Vendor\Models\BusinessMember;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * DEMO DATA, development and end-to-end tests only (ADMIN_DASHBOARD.md §6). One staff account per admin role, all
 * with the SAME publicly known password and TOTP secret below, plus one business waiting for review. Anyone who reads
 * this file can sign in as these accounts, so it refuses to run in production.
 *
 *   php artisan db:seed --class=DemoStaffSeeder
 *   login: super@staff.demo.tolbazar.test (also ops@, finance@, support@, moderator@)
 */
class DemoStaffSeeder extends Seeder
{
    public const PASSWORD = 'demo-staff-password';

    /** Base32 TOTP secret shared by every demo staff account (dev/test only). */
    public const TOTP_SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

    public const ROLES = [
        'super' => 'admin_super',
        'ops' => 'admin_ops',
        'finance' => 'admin_finance',
        'support' => 'admin_support',
        'moderator' => 'admin_moderator',
    ];

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('DemoStaffSeeder must never run in production.');
        }

        DB::transaction(function () {
            foreach (self::ROLES as $handle => $role) {
                $email = "{$handle}@staff.demo.tolbazar.test";
                if (User::query()->where('email', $email)->exists()) {
                    continue;
                }
                $u = new User(['name' => 'DEMO staff '.$handle, 'email' => $email]);
                $u->forceFill([
                    'password' => self::PASSWORD,
                    'two_factor_secret' => self::TOTP_SECRET,
                    'two_factor_confirmed_at' => now(),
                ])->save();
                $u->assignRole($role);
            }

            // One business waiting for review, so the approval queue has work.
            $legal = 'DEMO DATA Pending review shop';
            if (! Business::query()->where('legal_name', $legal)->exists()) {
                $owner = User::query()->create(['phone' => '+93799009020', 'name' => 'DEMO pending shop owner']);
                $owner->assignRole('customer');
                $b = new Business(['legal_name' => $legal, 'display_name' => ['en' => 'Demo pending shop', 'ps' => 'ازمويښتي پلورنځی'],
                    'type' => 'sole_trader', 'phone' => '+93799009020', 'province_id' => 1]);
                $b->forceFill(['owner_user_id' => $owner->id, 'status' => 'pending_review', 'submitted_at' => now()])->save();
                BusinessMember::query()->create(['business_id' => $b->id, 'user_id' => $owner->id, 'role' => 'owner', 'status' => 'active', 'joined_at' => now()]);
            }
        });

        $this->command?->warn('DEMO staff accounts created with a PUBLIC password and TOTP secret. Never use outside development.');
    }
}
