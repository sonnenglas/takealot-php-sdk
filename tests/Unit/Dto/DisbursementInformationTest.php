<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Dto;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Dto\Balances;
use Sonnenglas\Takealot\Dto\DisbursementInformation;

final class DisbursementInformationTest extends TestCase
{
    #[Test]
    public function it_hydrates_nested_balances(): void
    {
        $dto = DisbursementInformation::fromArray([
            'balances' => [
                'current' => 15000.5,
                'available' => 12500,
                'held_back' => 2500.5,
            ],
        ]);

        $this->assertInstanceOf(Balances::class, $dto->balances);
        $this->assertSame(15000.5, $dto->balances->current);
        $this->assertSame(12500.0, $dto->balances->available);
        $this->assertSame(2500.5, $dto->balances->heldBack);
    }

    #[Test]
    public function it_defaults_missing_balances_to_null(): void
    {
        $dto = DisbursementInformation::fromArray([]);

        $this->assertNull($dto->balances);
    }
}
