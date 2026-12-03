<?php

namespace App\Modules\Identity\Console;

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\PhoneNumber;
use App\Modules\Identity\Services\TwoFactorService;
use App\Modules\Shared\Audit\Audit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Bootstraps a staff/admin account with a password and a TOTP secret.
 * The password and TOTP enrollment URI are printed ONCE; nothing is logged.
 */
final class CreateAdminCommand extends Command
{
    protected $signature = 'identity:create-admin {phone} {--email=} {--name=} {--role=admin_super}';

    protected $description = 'Create an admin user with password + TOTP (prints credentials once)';

    public function handle(TwoFactorService $twoFactor): int
    {
        $phone = PhoneNumber::normalize($this->argument('phone'));
        $role = (string) $this->option('role');
        if ($phone === null) {
            $this->error('Invalid Afghan mobile number.');

            return self::FAILURE;
        }
        if (! str_starts_with($role, 'admin_')) {
            $this->error('Role must be one of the admin_* roles.');

            return self::FAILURE;
        }
        if (User::query()->where('phone', $phone)->exists()) {
            $this->error('A user with this phone already exists.');

            return self::FAILURE;
        }

        $password = Str::password(20);
        $secret = $twoFactor->generateSecret();

        $user = DB::transaction(function () use ($phone, $password, $secret, $role) {
            $user = new User(['phone' => $phone, 'email' => $this->option('email'), 'name' => $this->option('name')]);
            $user->forceFill([
                'password' => $password,
                'phone_verified_at' => now(),
                'two_factor_secret' => $secret,
                'two_factor_confirmed_at' => now(),
            ])->save();
            $user->profile()->create();
            $user->assignRole($role);
            Audit::record('admin.created_by_cli', $user, after: ['role' => $role], actorRole: 'system');

            return $user;
        });

        $this->warn('Shown once. Store the password in a password manager and scan the URI into an authenticator app.');
        $this->line('user:     '.$user->uuid);
        $this->line('login:    '.$phone);
        $this->line('password: '.$password);
        $this->line('totp uri: '.$twoFactor->provisioningUri($user, $secret));

        return self::SUCCESS;
    }
}
