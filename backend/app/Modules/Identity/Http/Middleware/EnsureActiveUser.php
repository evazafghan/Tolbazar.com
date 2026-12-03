<?php

namespace App\Modules\Identity\Http\Middleware;

use App\Modules\Shared\Errors\ProblemException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Suspended/banned users keep no access, even with a still-valid token. */
final class EnsureActiveUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user !== null && method_exists($user, 'isActive') && ! $user->isActive()) {
            throw ProblemException::make(403, 'ACCOUNT_SUSPENDED');
        }

        return $next($request);
    }
}
