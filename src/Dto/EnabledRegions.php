<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Dto;

use Sonnenglas\Takealot\Dto\Concerns\HydratesFromArray;

/**
 * The list of enabled regions for facilities. Each region includes its ID and
 * code.
 */
final readonly class EnabledRegions
{
    use HydratesFromArray;

    /**
     * @param list<EnabledRegion> $regions
     */
    public function __construct(
        public array $regions = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            regions: array_map(
                static fn (array $r): EnabledRegion => EnabledRegion::fromArray($r),
                self::listOfArrays($data, 'regions'),
            ),
        );
    }
}
