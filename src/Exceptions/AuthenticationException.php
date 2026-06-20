<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Exceptions;

/**
 * Thrown when the API rejects the request because the API key is missing,
 * invalid, or lacks access to the requested resource (HTTP 401 / 403).
 */
final class AuthenticationException extends ApiException
{
}
