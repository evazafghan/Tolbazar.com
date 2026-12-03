<?php

namespace App\Modules\Shared\Errors;

use RuntimeException;

/**
 * A domain error rendered as RFC 9457 problem+json.
 *
 * `code` is a stable machine code (SCREAMING_SNAKE_CASE) that clients localize.
 * The human `title` is looked up in lang/{locale}/problems.php by code.
 */
class ProblemException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $extra  extra members merged into the problem body
     * @param  array<string, string>  $headers
     */
    public function __construct(
        public readonly int $status,
        public readonly string $errorCode,
        public readonly array $extra = [],
        public readonly array $headers = [],
        ?string $detail = null,
    ) {
        parent::__construct($detail ?? $errorCode);
    }

    public static function make(int $status, string $code, array $extra = [], array $headers = []): self
    {
        return new self($status, $code, $extra, $headers);
    }
}
