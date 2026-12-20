<?php

namespace App\Modules\Shared\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives every request a trace id (UUIDv7), returned as X-Request-Id and in problem bodies.
 * An incoming X-Request-Id from the edge proxy is reused when it is a UUID or nginx's
 * $request_id (32 hex digits), so the edge's access log and the API's logs share one id.
 */
final class AssignRequestId
{
    public function handle(Request $request, Closure $next): Response
    {
        $incoming = (string) $request->headers->get('X-Request-Id', '');
        $id = Str::isUuid($incoming) || preg_match('/^[0-9a-fA-F]{32}$/', $incoming) === 1
            ? strtolower($incoming)
            : (string) Str::uuid7();

        $request->attributes->set('request_id', $id);
        Log::withContext(['request_id' => $id]);

        $response = $next($request);
        $response->headers->set('X-Request-Id', $id);

        return $response;
    }
}
