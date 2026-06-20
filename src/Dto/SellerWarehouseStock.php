<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Dto;

use Sonnenglas\Takealot\Dto\Concerns\HydratesFromArray;

/**
 * Stock information for an offer at a specific seller warehouse.
 */
final readonly class SellerWarehouseStock
{
    use HydratesFromArray;

    public function __construct(
        public ?int $sellerWarehouseId = null,
        public ?int $quantityAvailable = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            sellerWarehouseId: self::optionalInt($data, 'seller_warehouse_id'),
            quantityAvailable: self::optionalInt($data, 'quantity_available'),
        );
    }
}
