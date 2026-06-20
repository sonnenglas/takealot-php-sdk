<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Dto;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Dto\TakealotRegionStock;
use Sonnenglas\Takealot\Enums\Region;

final class TakealotRegionStockTest extends TestCase
{
    #[Test]
    public function it_maps_every_field_and_parses_region(): void
    {
        $dto = TakealotRegionStock::fromArray([
            'region' => 'JHB',
            'quantity_available' => 100,
            'stock_on_way' => 50,
            'stock_in_receiving' => 20,
            'stock_30_days_cover' => 100,
            'quantity_sold_30_days' => 80,
        ]);

        $this->assertSame(Region::Jhb, $dto->region);
        $this->assertSame(100, $dto->quantityAvailable);
        $this->assertSame(50, $dto->stockOnWay);
        $this->assertSame(20, $dto->stockInReceiving);
        $this->assertSame(100, $dto->stock30DaysCover);
        $this->assertSame(80, $dto->quantitySold30Days);
    }

    #[Test]
    public function it_yields_null_region_for_unknown_value(): void
    {
        $dto = TakealotRegionStock::fromArray(['region' => 'XXX']);

        $this->assertNull($dto->region);
    }

    #[Test]
    public function it_defaults_missing_fields_to_null(): void
    {
        $dto = TakealotRegionStock::fromArray([]);

        $this->assertNull($dto->region);
        $this->assertNull($dto->quantityAvailable);
        $this->assertNull($dto->stockOnWay);
        $this->assertNull($dto->stockInReceiving);
        $this->assertNull($dto->stock30DaysCover);
        $this->assertNull($dto->quantitySold30Days);
    }
}
