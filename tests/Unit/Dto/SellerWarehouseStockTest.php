<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Dto;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Dto\SellerWarehouseStock;

final class SellerWarehouseStockTest extends TestCase
{
    #[Test]
    public function it_maps_every_field(): void
    {
        $dto = SellerWarehouseStock::fromArray([
            'seller_warehouse_id' => 1234,
            'quantity_available' => 100,
        ]);

        $this->assertSame(1234, $dto->sellerWarehouseId);
        $this->assertSame(100, $dto->quantityAvailable);
    }

    #[Test]
    public function it_defaults_missing_fields_to_null(): void
    {
        $dto = SellerWarehouseStock::fromArray([]);

        $this->assertNull($dto->sellerWarehouseId);
        $this->assertNull($dto->quantityAvailable);
    }
}
