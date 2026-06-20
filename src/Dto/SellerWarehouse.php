<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Dto;

use Sonnenglas\Takealot\Dto\Concerns\HydratesFromArray;
use Sonnenglas\Takealot\Enums\Region;

/**
 * A seller's warehouse location.
 */
final readonly class SellerWarehouse
{
    use HydratesFromArray;

    public function __construct(
        public ?int $sellerWarehouseId = null,
        public ?string $name = null,
        public ?string $addressLine1 = null,
        public ?string $addressLine2 = null,
        public ?string $suburb = null,
        public ?string $city = null,
        public ?string $postalCode = null,
        public ?Region $region = null,
        public ?string $country = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $region = self::optionalString($data, 'region');

        return new self(
            sellerWarehouseId: self::optionalInt($data, 'seller_warehouse_id'),
            name: self::optionalString($data, 'name'),
            addressLine1: self::optionalString($data, 'address_line_1'),
            addressLine2: self::optionalString($data, 'address_line_2'),
            suburb: self::optionalString($data, 'suburb'),
            city: self::optionalString($data, 'city'),
            postalCode: self::optionalString($data, 'postal_code'),
            region: $region !== null && $region !== '' ? Region::tryFrom($region) : null,
            country: self::optionalString($data, 'country'),
        );
    }
}
