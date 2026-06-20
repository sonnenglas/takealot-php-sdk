<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Dto\Concerns;

use Sonnenglas\Takealot\Exceptions\ApiException;

/**
 * Shared, strict array-access helpers for hydrating readonly DTOs from decoded
 * JSON. Every helper throws {@see ApiException} on a type mismatch so malformed
 * upstream payloads fail loudly rather than producing half-populated objects.
 *
 * Numeric helpers accept JSON integers where a float is expected (PHP's
 * json_decode yields `int` for whole numbers such as a `5.0` fee serialised as
 * `5`).
 */
trait HydratesFromArray
{
    /**
     * @param array<string, mixed> $data
     */
    protected static function requireString(array $data, string $key): string
    {
        $value = $data[$key] ?? null;
        if (! is_string($value)) {
            throw new ApiException(self::hydrationError($key, 'string'), 0, $data);
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $data
     */
    protected static function requireInt(array $data, string $key): int
    {
        $value = $data[$key] ?? null;
        if (! is_int($value)) {
            throw new ApiException(self::hydrationError($key, 'integer'), 0, $data);
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $data
     */
    protected static function requireFloat(array $data, string $key): float
    {
        $value = $data[$key] ?? null;
        if (is_int($value)) {
            return (float) $value;
        }
        if (! is_float($value)) {
            throw new ApiException(self::hydrationError($key, 'number'), 0, $data);
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $data
     */
    protected static function optionalString(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;
        if ($value === null) {
            return null;
        }
        if (! is_string($value)) {
            throw new ApiException(self::hydrationError($key, 'string'), 0, $data);
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $data
     */
    protected static function optionalInt(array $data, string $key): ?int
    {
        $value = $data[$key] ?? null;
        if ($value === null) {
            return null;
        }
        if (! is_int($value)) {
            throw new ApiException(self::hydrationError($key, 'integer'), 0, $data);
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $data
     */
    protected static function optionalFloat(array $data, string $key): ?float
    {
        $value = $data[$key] ?? null;
        if ($value === null) {
            return null;
        }
        if (is_int($value)) {
            return (float) $value;
        }
        if (! is_float($value)) {
            throw new ApiException(self::hydrationError($key, 'number'), 0, $data);
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $data
     */
    protected static function optionalBool(array $data, string $key): ?bool
    {
        $value = $data[$key] ?? null;
        if ($value === null) {
            return null;
        }
        if (! is_bool($value)) {
            throw new ApiException(self::hydrationError($key, 'boolean'), 0, $data);
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>|null
     */
    protected static function optionalAssocArray(array $data, string $key): ?array
    {
        $value = $data[$key] ?? null;
        if ($value === null) {
            return null;
        }
        if (! is_array($value)) {
            throw new ApiException(self::hydrationError($key, 'object'), 0, $data);
        }

        /** @var array<string, mixed> $value */
        return $value;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return list<array<string, mixed>>
     */
    protected static function listOfArrays(array $data, string $key): array
    {
        $value = $data[$key] ?? null;
        if ($value === null) {
            return [];
        }
        if (! is_array($value)) {
            throw new ApiException(self::hydrationError($key, 'array'), 0, $data);
        }

        $list = [];
        foreach ($value as $item) {
            if (! is_array($item)) {
                throw new ApiException(self::hydrationError($key.'[]', 'object'), 0, $data);
            }
            /** @var array<string, mixed> $item */
            $list[] = $item;
        }

        return $list;
    }

    private static function hydrationError(string $key, string $type): string
    {
        return sprintf('Takealot API response field "%s" must be a %s when present', $key, $type);
    }
}
