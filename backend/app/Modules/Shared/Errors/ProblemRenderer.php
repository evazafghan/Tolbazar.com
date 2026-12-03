<?php

namespace App\Modules\Shared\Errors;

use App\Modules\Shared\Validation\HasErrorCode;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Exceptions\MissingAbilityException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Converts any exception raised in the API into an RFC 9457 problem document.
 */
final class ProblemRenderer
{
    public function render(Throwable $e, Request $request): JsonResponse
    {
        // Laravel converts some exceptions to HTTP exceptions before render callbacks run;
        // classify the original so codes like TOKEN_ABILITY_MISSING survive.
        $prev = $e->getPrevious();
        if ($e instanceof HttpExceptionInterface && ($prev instanceof AuthorizationException || $prev instanceof ModelNotFoundException)) {
            $e = $prev;
        }

        [$status, $code, $extra, $headers] = $this->classify($e);

        $body = [
            'type' => rtrim((string) config('tolbazar.problem_base_uri'), '/').'/'.Str::slug(strtolower($code)),
            'title' => $this->title($code, $status),
            'status' => $status,
            'code' => $code,
        ] + $extra;

        if ($status >= 500 && config('app.debug')) {
            $body['debug'] = ['exception' => $e::class, 'message' => $e->getMessage()];
        }

        $body['trace_id'] = $request->attributes->get('request_id');

        return new JsonResponse($body, $status, $headers + ['Content-Type' => 'application/problem+json']);
    }

    /** @return array{0:int,1:string,2:array<string,mixed>,3:array<string,string>} */
    private function classify(Throwable $e): array
    {
        return match (true) {
            $e instanceof ProblemException => [$e->status, $e->errorCode, $e->extra, $e->headers],
            $e instanceof ValidationException => [422, 'VALIDATION_FAILED', ['errors' => $this->validationCodes($e)], []],
            $e instanceof AuthenticationException => [401, 'UNAUTHENTICATED', [], []],
            $e instanceof MissingAbilityException => [403, 'TOKEN_ABILITY_MISSING', [], []],
            $e instanceof AuthorizationException => [403, 'FORBIDDEN', [], []],
            // Never reveal the model class or id in a 404.
            $e instanceof ModelNotFoundException => [404, 'NOT_FOUND', [], []],
            $e instanceof ThrottleRequestsException => [429, 'RATE_LIMITED', [], $this->stringHeaders($e->getHeaders())],
            $e instanceof HttpExceptionInterface => [$e->getStatusCode(), $this->httpCode($e->getStatusCode()), [], $this->stringHeaders($e->getHeaders())],
            default => [500, 'SERVER_ERROR', [], []],
        };
    }

    /**
     * Validation errors as stable codes, e.g. {"phone": ["REQUIRED"]}.
     *
     * @return array<string, list<string>>
     */
    private function validationCodes(ValidationException $e): array
    {
        $out = [];
        foreach ($e->validator->failed() as $field => $rules) {
            foreach (array_keys($rules) as $rule) {
                $out[$field][] = is_a($rule, HasErrorCode::class, true)
                    ? $rule::errorCode()
                    : strtoupper(Str::snake(class_basename($rule)));
            }
        }
        // Errors added manually with $validator->errors()->add(field, CODE)
        foreach ($e->errors() as $field => $messages) {
            if (! isset($out[$field])) {
                $out[$field] = array_values(array_filter($messages, fn ($m) => preg_match('/^[A-Z0-9_]+$/', $m)));
                if ($out[$field] === []) {
                    $out[$field] = ['INVALID'];
                }
            }
        }

        return $out;
    }

    private function httpCode(int $status): string
    {
        return match ($status) {
            400 => 'BAD_REQUEST',
            401 => 'UNAUTHENTICATED',
            403 => 'FORBIDDEN',
            404 => 'NOT_FOUND',
            405 => 'METHOD_NOT_ALLOWED',
            409 => 'CONFLICT',
            413 => 'PAYLOAD_TOO_LARGE',
            415 => 'UNSUPPORTED_MEDIA_TYPE',
            419 => 'UNAUTHENTICATED',
            426 => 'UPGRADE_REQUIRED',
            429 => 'RATE_LIMITED',
            503 => 'SERVICE_UNAVAILABLE',
            default => $status >= 500 ? 'SERVER_ERROR' : 'HTTP_'.$status,
        };
    }

    private function title(string $code, int $status): string
    {
        $key = 'problems.'.$code;
        $title = __($key);

        return $title !== $key ? $title : __('problems.generic_'.($status >= 500 ? '500' : '400'));
    }

    /** @return array<string,string> */
    private function stringHeaders(array $headers): array
    {
        return array_map(fn ($v) => is_array($v) ? implode(', ', $v) : (string) $v, $headers);
    }
}
