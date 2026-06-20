<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Dto;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Dto\EnabledRegion;
use Sonnenglas\Takealot\Dto\EnabledRegions;

final class EnabledRegionsTest extends TestCase
{
    #[Test]
    public function it_hydrates_nested_regions(): void
    {
        $dto = EnabledRegions::fromArray([
            'regions' => [
                ['id' => 1, 'code' => 'CPT'],
                ['id' => 2, 'code' => 'JHB'],
            ],
        ]);

        $this->assertCount(2, $dto->regions);
        $this->assertInstanceOf(EnabledRegion::class, $dto->regions[0]);
        $this->assertSame(1, $dto->regions[0]->id);
        $this->assertSame('CPT', $dto->regions[0]->code);
        $this->assertSame('JHB', $dto->regions[1]->code);
    }

    #[Test]
    public function it_defaults_missing_regions_to_empty_list(): void
    {
        $dto = EnabledRegions::fromArray([]);

        $this->assertSame([], $dto->regions);
    }
}
