<?php

namespace App\Modules\Identity\Contracts;

/**
 * Extra sign-in rules that other modules contribute for an app, without Identity
 * depending on them (dependency inversion). Implementations are tagged
 * `identity.login_guards` in the container.
 */
interface AppLoginGuard
{
    /**
     * Throw a ProblemException to refuse the sign-in.
     *
     * @param  string  $method  "otp" or "password" (password + second factor)
     */
    public function check(int $userId, string $app, string $method): void;
}
