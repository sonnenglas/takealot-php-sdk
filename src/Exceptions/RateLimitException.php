<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Exceptions;

use Throwable;

/**
 * Thrown when the API returns HTTP 429 and the client has exhausted its
 * automatic retries. The Takealot rate limits are undocumented, so the client
 * retries on 429 honouring the `Retry-After` header before giving up.
 */
final class RateLimitException extends ApiException
{
    /**
     * @param array<string, mixed> $responseBody
     * @param int|null $retryAfter Number of seconds the caller should
     *                             wait before retrying, parsed from the
     *                             `Retry-After` response header. `null`
     *                             when the header was missing or
     *                             unparseable.
     */
    public function __construct(
        string $message,
        int $statusCode,
        array $responseBody = [],
        ?Throwable $previous = null,
        public readonly ?int $retryAfter = null,
    ) {
        parent::__construct($message, $statusCode, $responseBody, $previous);
    }
}
