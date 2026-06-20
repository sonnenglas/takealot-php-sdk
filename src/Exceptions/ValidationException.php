<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Exceptions;

/**
 * Thrown when the API rejects the request parameters (HTTP 400). The
 * individual validation errors are available via {@see ApiException::$responseBody}
 * under the `errors` key.
 */
final class ValidationException extends ApiException
{
}
