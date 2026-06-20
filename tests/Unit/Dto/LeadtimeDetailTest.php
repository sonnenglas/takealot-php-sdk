<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Dto;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Dto\LeadtimeDetail;

final class LeadtimeDetailTest extends TestCase
{
    #[Test]
    public function it_maps_every_field(): void
    {
        $dto = LeadtimeDetail::fromArray([
            'min_days' => 3,
            'max_days' => 7,
        ]);

        $this->assertSame(3, $dto->minDays);
        $this->assertSame(7, $dto->maxDays);
    }

    #[Test]
    public function it_defaults_missing_fields_to_null(): void
    {
        $dto = LeadtimeDetail::fromArray([]);

        $this->assertNull($dto->minDays);
        $this->assertNull($dto->maxDays);
    }
}
