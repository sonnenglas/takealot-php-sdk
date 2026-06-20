<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Http;

/**
 * Abstraction over sleeping between retries so tests can assert on (and skip)
 * the delays without actually pausing.
 */
interface Sleeper
{
    public function sleep(int $milliseconds): void;
}
