<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Exceptions;

/**
 * Thrown when a single-item endpoint returns HTTP 404. The Takealot API
 * returns an empty body in this case, so {@see ApiException::$responseBody}
 * will usually be an empty array.
 */
final class NotFoundException extends ApiException
{
}
