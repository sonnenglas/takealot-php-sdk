<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Http;

/**
 * Serialises an associative array of query parameters into a query string that
 * the Takealot API understands.
 *
 * Array values are expanded into repeated keys (`fields=a&fields=b`) — the
 * `form`/`explode=true` style used by the OpenAPI spec — rather than PHP's
 * default `fields[0]=a&fields[1]=b`. Booleans become the literal strings
 * `true`/`false`. `null` values are omitted entirely.
 */
final class QueryBuilder
{
    /**
     * @param array<string, scalar|array<int, scalar>|null> $params
     */
    public static function build(array $params): string
    {
        $pairs = [];

        foreach ($params as $key => $value) {
            if ($value === null) {
                continue;
            }

            if (is_array($value)) {
                foreach ($value as $item) {
                    $pairs[] = rawurlencode($key).'='.rawurlencode(self::stringify($item));
                }

                continue;
            }

            $pairs[] = rawurlencode($key).'='.rawurlencode(self::stringify($value));
        }

        return implode('&', $pairs);
    }

    private static function stringify(string|int|float|bool $value): string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return (string) $value;
    }
}
