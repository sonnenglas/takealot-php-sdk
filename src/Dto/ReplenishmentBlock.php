<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Dto;

use Sonnenglas\Takealot\Dto\Concerns\HydratesFromArray;
use Sonnenglas\Takealot\Enums\Region;

/**
 * Information about a replenishment block on an offer. A replenishment block
 * prevents or limits the seller from sending more stock to Takealot warehouses.
 */
final readonly class ReplenishmentBlock
{
    use HydratesFromArray;

    public function __construct(
        public ?Region $region = null,
        public ?bool $isReplenBlocked = null,
        public ?int $replenBlockMaxQty = null,
        public ?string $replenBlockReason = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $region = self::optionalString($data, 'region');

        return new self(
            region: $region !== null && $region !== '' ? Region::tryFrom($region) : null,
            isReplenBlocked: self::optionalBool($data, 'is_replen_blocked'),
            replenBlockMaxQty: self::optionalInt($data, 'replen_block_max_qty'),
            replenBlockReason: self::optionalString($data, 'replen_block_reason'),
        );
    }
}
