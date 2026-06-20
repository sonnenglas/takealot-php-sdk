<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Dto;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Dto\EnabledRegion;

final class EnabledRegionTest extends TestCase
{
    #[Test]
    public function it_maps_every_field(): void
    {
        $dto = EnabledRegion::fromArray([
            'id' => 1,
            'code' => 'CPT',
        ]);

        $this->assertSame(1, $dto->id);
        $this->assertSame('CPT', $dto->code);
    }

    #[Test]
    public function it_defaults_missing_fields_to_null(): void
    {
        $dto = EnabledRegion::fromArray([]);

        $this->assertNull($dto->id);
        $this->assertNull($dto->code);
    }
}
