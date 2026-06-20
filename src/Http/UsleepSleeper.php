<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Http;

final class UsleepSleeper implements Sleeper
{
    public function sleep(int $milliseconds): void
    {
        if ($milliseconds <= 0) {
            return;
        }

        usleep($milliseconds * 1000);
    }
}
