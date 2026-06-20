<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Fixtures;

use RuntimeException;

final class FixtureLoader
{
    public static function raw(string $name): string
    {
        $path = __DIR__.'/'.$name.'.json';
        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException("Fixture not found: {$name}");
        }

        return $contents;
    }

    /**
     * @return array<string, mixed>
     */
    public static function asArray(string $name): array
    {
        $decoded = json_decode(self::raw($name), true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($decoded)) {
            throw new RuntimeException("Fixture is not a JSON object: {$name}");
        }

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }
}
