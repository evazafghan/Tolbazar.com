<?php

namespace App\Modules\Cart\Http\Middleware;

use App\Modules\Shared\Errors\ProblemException;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guests may use the cart; a bearer token, when sent, must be a valid, active customer token.
 * (A wrong or expired token is an error, never a silent fallback to the guest cart.)
 */
final class OptionalCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->bearerToken() !== null) {
            $user = Auth::guard('sanctum')->user();
            if ($user === null) {
                throw ProblemException::make(401, 'UNAUTHENTICATED');
            }
            if (! $user->tokenCan('customer:*')) {
                throw ProblemException::make(403, 'TOKEN_ABILITY_MISSING');
            }
            if (method_exists($user, 'isActive') && ! $user->isActive()) {
                throw ProblemException::make(403, 'ACCOUNT_SUSPENDED');
            }
            Auth::setUser($user);
        }

        return $next($request);
    }
}
