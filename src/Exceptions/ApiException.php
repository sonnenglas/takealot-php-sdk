<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Exceptions;

use Throwable;

class ApiException extends TakealotException
{
    /**
     * @param array<string, mixed> $responseBody
     */
    public function __construct(
        string $message,
        public readonly int $statusCode,
        public readonly array $responseBody = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }
}
