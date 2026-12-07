<?php

namespace App\Modules\Shared\Idempotency;

use App\Modules\Shared\Errors\ProblemException;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * `Idempotency-Key` handling for money, bid and redemption endpoints (route middleware
 * `idempotent`). The key is scoped to the caller and the route:
 * - first request: runs, and its response is stored unless it is a 5xx (a server error
 *   may be retried with the same key);
 * - same key + same body: the stored response is replayed (`Idempotent-Replayed: true`);
 * - same key + different body: 422 IDEMPOTENCY_KEY_REUSED;
 * - same key while the first request is still running: 409 IDEMPOTENCY_IN_PROGRESS.
 */
final class Idempotent
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = (string) $request->header('Idempotency-Key');
        if (! preg_match('/^[A-Za-z0-9_-]{16,64}$/', $key)) {
            throw ProblemException::make(400, 'IDEMPOTENCY_KEY_REQUIRED');
        }
        $scope = mb_substr(($request->user()?->getAuthIdentifier() ?? 'guest').':'.($request->route()?->getName() ?? $request->path()), 0, 120);
        $hash = hash('sha256', $request->method().' '.$request->path()."\n".json_encode(self::canonical($request->all())));

        $existing = $this->claim($scope, $key, $hash);
        if ($existing !== null) {
            return $this->replay($existing, $hash);
        }

        try {
            $response = $next($request);
        } catch (\Throwable $e) {
            DB::table('idempotency_keys')->where('scope', $scope)->where('key', $key)->delete();
            throw $e;
        }

        if ($response->getStatusCode() >= 500) {
            DB::table('idempotency_keys')->where('scope', $scope)->where('key', $key)->delete();
        } else {
            DB::table('idempotency_keys')->where('scope', $scope)->where('key', $key)->update([
                'status' => 'completed',
                'response_status' => $response->getStatusCode(),
                'response_body' => $response->getContent() !== '' ? $response->getContent() : null,
                'completed_at' => now(),
            ]);
        }

        return $response;
    }

    /** Inserts the key; returns the existing row when the key is already known. */
    private function claim(string $scope, string $key, string $hash): ?object
    {
        $ttl = now()->subHours((int) config('tolbazar.idempotency.retention_hours'));
        DB::table('idempotency_keys')->where('scope', $scope)->where('key', $key)->where('created_at', '<', $ttl)->delete();
        $inserted = DB::table('idempotency_keys')->insertOrIgnore([
            'scope' => $scope, 'key' => $key, 'request_hash' => $hash, 'status' => 'processing', 'created_at' => now(),
        ]);

        return $inserted === 1 ? null : DB::table('idempotency_keys')->where('scope', $scope)->where('key', $key)->first();
    }

    private function replay(object $row, string $hash): Response
    {
        if (! hash_equals($row->request_hash, $hash)) {
            throw ProblemException::make(422, 'IDEMPOTENCY_KEY_REUSED');
        }
        if ($row->status !== 'completed') {
            throw ProblemException::make(409, 'IDEMPOTENCY_IN_PROGRESS', [], ['Retry-After' => '1']);
        }
        $body = $row->response_body !== null ? json_decode($row->response_body, true) : null;
        $response = new JsonResponse($body, (int) $row->response_status);
        if ($response->getStatusCode() >= 400) {
            $response->headers->set('Content-Type', 'application/problem+json');
        }
        $response->headers->set('Idempotent-Replayed', 'true');

        return $response;
    }

    private static function canonical(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }
        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map(self::canonical(...), $value);
    }
}
