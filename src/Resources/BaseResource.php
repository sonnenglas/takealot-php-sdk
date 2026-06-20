<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Resources;

use Sonnenglas\Takealot\Http\HttpClient;

abstract class BaseResource
{
    public function __construct(protected readonly HttpClient $http)
    {
    }

    /**
     * Extract the `continuation_token` from a list response, normalising the
     * empty string to null.
     *
     * @param array<string, mixed> $response
     */
    protected function continuationToken(array $response): ?string
    {
        $token = $response['continuation_token'] ?? null;

        return is_string($token) && $token !== '' ? $token : null;
    }

    /**
     * Extract the optional total `count` from a list response.
     *
     * @param array<string, mixed> $response
     */
    protected function count(array $response): ?int
    {
        $count = $response['count'] ?? null;

        return is_int($count) ? $count : null;
    }

    /**
     * Extract the raw `items` array from a list response.
     *
     * @param array<string, mixed> $response
     *
     * @return list<array<string, mixed>>
     */
    protected function items(array $response): array
    {
        $items = $response['items'] ?? [];
        if (! is_array($items)) {
            return [];
        }

        $list = [];
        foreach ($items as $item) {
            if (is_array($item)) {
                /** @var array<string, mixed> $item */
                $list[] = $item;
            }
        }

        return $list;
    }
}
