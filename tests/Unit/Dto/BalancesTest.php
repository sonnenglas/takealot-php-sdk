<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Dto;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Dto\Balances;

final class BalancesTest extends TestCase
{
    #[Test]
    public function it_maps_every_field_and_coerces_int_to_float(): void
    {
        $dto = Balances::fromArray([
            'current' => 15000.5,
            'available' => 12500,
            'held_back' => 2500.5,
        ]);

        $this->assertSame(15000.5, $dto->current);
        $this->assertSame(12500.0, $dto->available);
        $this->assertSame(2500.5, $dto->heldBack);
    }

    #[Test]
    public function it_defaults_missing_fields_to_null(): void
    {
        $dto = Balances::fromArray([]);

        $this->assertNull($dto->current);
        $this->assertNull($dto->available);
        $this->assertNull($dto->heldBack);
    }
}
