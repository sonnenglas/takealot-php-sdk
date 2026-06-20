<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Dto;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Dto\SellerWarehouse;
use Sonnenglas\Takealot\Enums\Region;

final class SellerWarehouseTest extends TestCase
{
    #[Test]
    public function it_maps_every_field_and_parses_region(): void
    {
        $dto = SellerWarehouse::fromArray([
            'seller_warehouse_id' => 1234,
            'name' => 'Main Distribution Center',
            'address_line_1' => '123 Industrial Road',
            'address_line_2' => 'Unit 5',
            'suburb' => 'Montague Gardens',
            'city' => 'Cape Town',
            'postal_code' => '7441',
            'region' => 'CPT',
            'country' => 'South Africa',
        ]);

        $this->assertSame(1234, $dto->sellerWarehouseId);
        $this->assertSame('Main Distribution Center', $dto->name);
        $this->assertSame('123 Industrial Road', $dto->addressLine1);
        $this->assertSame('Unit 5', $dto->addressLine2);
        $this->assertSame('Montague Gardens', $dto->suburb);
        $this->assertSame('Cape Town', $dto->city);
        $this->assertSame('7441', $dto->postalCode);
        $this->assertSame(Region::Cpt, $dto->region);
        $this->assertSame('South Africa', $dto->country);
    }

    #[Test]
    public function it_defaults_missing_fields_to_null(): void
    {
        $dto = SellerWarehouse::fromArray([]);

        $this->assertNull($dto->sellerWarehouseId);
        $this->assertNull($dto->name);
        $this->assertNull($dto->region);
        $this->assertNull($dto->country);
    }
}
