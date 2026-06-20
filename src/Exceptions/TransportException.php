<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Exceptions;

/**
 * Thrown when the underlying PSR-18 HTTP client fails to deliver the request
 * (DNS failure, connection refused, TLS error, timeout, …). Carries status
 * code 0 because no HTTP response was received.
 */
final class TransportException extends ApiException
{
}
