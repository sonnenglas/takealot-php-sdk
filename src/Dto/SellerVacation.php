<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Dto;

use Sonnenglas\Takealot\Dto\Concerns\HydratesFromArray;

/**
 * A vacation period during which the seller is unavailable.
 */
final readonly class SellerVacation
{
    use HydratesFromArray;

    public function __construct(
        public ?int $vacationId = null,
        public ?string $dateStart = null,
        public ?string $dateEnd = null,
        public ?bool $enabled = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            vacationId: self::optionalInt($data, 'vacation_id'),
            dateStart: self::optionalString($data, 'date_start'),
            dateEnd: self::optionalString($data, 'date_end'),
            enabled: self::optionalBool($data, 'enabled'),
        );
    }
}
