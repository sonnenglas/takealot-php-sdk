<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Dto;

use Sonnenglas\Takealot\Dto\Concerns\HydratesFromArray;

/**
 * The balance breakdown for a seller account.
 */
final readonly class Balances
{
    use HydratesFromArray;

    public function __construct(
        public ?float $current = null,
        public ?float $available = null,
        public ?float $heldBack = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            current: self::optionalFloat($data, 'current'),
            available: self::optionalFloat($data, 'available'),
            heldBack: self::optionalFloat($data, 'held_back'),
        );
    }
}
