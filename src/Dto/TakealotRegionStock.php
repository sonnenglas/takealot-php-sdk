<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Dto;

use Sonnenglas\Takealot\Dto\Concerns\HydratesFromArray;
use Sonnenglas\Takealot\Enums\Region;

/**
 * Stock information for an offer in a specific Takealot region.
 */
final readonly class TakealotRegionStock
{
    use HydratesFromArray;

    public function __construct(
        public ?Region $region = null,
        public ?int $quantityAvailable = null,
        public ?int $stockOnWay = null,
        public ?int $stockInReceiving = null,
        public ?int $stock30DaysCover = null,
        public ?int $quantitySold30Days = null,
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
            quantityAvailable: self::optionalInt($data, 'quantity_available'),
            stockOnWay: self::optionalInt($data, 'stock_on_way'),
            stockInReceiving: self::optionalInt($data, 'stock_in_receiving'),
            stock30DaysCover: self::optionalInt($data, 'stock_30_days_cover'),
            quantitySold30Days: self::optionalInt($data, 'quantity_sold_30_days'),
        );
    }
}
