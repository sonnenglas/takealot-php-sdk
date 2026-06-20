<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Dto;

use Sonnenglas\Takealot\Dto\Concerns\HydratesFromArray;

/**
 * A leadtime range configuration for a seller.
 */
final readonly class LeadtimeDetail
{
    use HydratesFromArray;

    public function __construct(
        public ?int $minDays = null,
        public ?int $maxDays = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            minDays: self::optionalInt($data, 'min_days'),
            maxDays: self::optionalInt($data, 'max_days'),
        );
    }
}
