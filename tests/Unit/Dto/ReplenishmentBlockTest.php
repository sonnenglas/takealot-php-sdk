<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Dto;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Dto\ReplenishmentBlock;
use Sonnenglas\Takealot\Enums\Region;

final class ReplenishmentBlockTest extends TestCase
{
    #[Test]
    public function it_maps_every_field_and_parses_region(): void
    {
        $dto = ReplenishmentBlock::fromArray([
            'region' => 'CPT',
            'is_replen_blocked' => true,
            'replen_block_max_qty' => 50,
            'replen_block_reason' => 'Overstock in warehouse',
        ]);

        $this->assertSame(Region::Cpt, $dto->region);
        $this->assertTrue($dto->isReplenBlocked);
        $this->assertSame(50, $dto->replenBlockMaxQty);
        $this->assertSame('Overstock in warehouse', $dto->replenBlockReason);
    }

    #[Test]
    public function it_defaults_missing_fields_to_null(): void
    {
        $dto = ReplenishmentBlock::fromArray([]);

        $this->assertNull($dto->region);
        $this->assertNull($dto->isReplenBlocked);
        $this->assertNull($dto->replenBlockMaxQty);
        $this->assertNull($dto->replenBlockReason);
    }
}
