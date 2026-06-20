<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Dto;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Dto\SellerVacation;

final class SellerVacationTest extends TestCase
{
    #[Test]
    public function it_maps_every_field(): void
    {
        $dto = SellerVacation::fromArray([
            'vacation_id' => 5678,
            'date_start' => '2025-12-20',
            'date_end' => '2026-01-05',
            'enabled' => true,
        ]);

        $this->assertSame(5678, $dto->vacationId);
        $this->assertSame('2025-12-20', $dto->dateStart);
        $this->assertSame('2026-01-05', $dto->dateEnd);
        $this->assertTrue($dto->enabled);
    }

    #[Test]
    public function it_defaults_missing_fields_to_null(): void
    {
        $dto = SellerVacation::fromArray([]);

        $this->assertNull($dto->vacationId);
        $this->assertNull($dto->dateStart);
        $this->assertNull($dto->dateEnd);
        $this->assertNull($dto->enabled);
    }
}
