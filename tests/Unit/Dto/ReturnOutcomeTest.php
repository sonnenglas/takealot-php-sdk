<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Dto;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Dto\ReturnOutcome;
use Sonnenglas\Takealot\Enums\ReturnOutcomeStatus;

final class ReturnOutcomeTest extends TestCase
{
    #[Test]
    public function it_maps_every_field_and_parses_status(): void
    {
        $dto = ReturnOutcome::fromArray([
            'outcome_id' => 12345,
            'status' => 'sellable_stock',
        ]);

        $this->assertSame(12345, $dto->outcomeId);
        $this->assertSame(ReturnOutcomeStatus::SellableStock, $dto->status);
        $this->assertSame('sellable_stock', $dto->statusRaw);
    }

    #[Test]
    public function it_preserves_raw_status_when_enum_is_unknown(): void
    {
        $dto = ReturnOutcome::fromArray([
            'outcome_id' => 1,
            'status' => 'future_outcome',
        ]);

        $this->assertNull($dto->status);
        $this->assertSame('future_outcome', $dto->statusRaw);
    }

    #[Test]
    public function it_defaults_missing_fields_to_null(): void
    {
        $dto = ReturnOutcome::fromArray([]);

        $this->assertNull($dto->outcomeId);
        $this->assertNull($dto->status);
        $this->assertNull($dto->statusRaw);
    }
}
