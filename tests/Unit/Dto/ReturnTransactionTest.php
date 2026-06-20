<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Dto;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Dto\ReturnTransaction;
use Sonnenglas\Takealot\Enums\TransactionType;

final class ReturnTransactionTest extends TestCase
{
    #[Test]
    public function it_maps_every_field_and_parses_type(): void
    {
        $dto = ReturnTransaction::fromArray([
            'transaction_type' => 'reversal-success-fee',
            'amount_incl_vat' => 115,
        ]);

        $this->assertSame(TransactionType::ReversalSuccessFee, $dto->transactionType);
        $this->assertSame('reversal-success-fee', $dto->transactionTypeRaw);
        $this->assertSame(115.0, $dto->amountInclVat);
    }

    #[Test]
    public function it_preserves_raw_type_when_enum_is_unknown(): void
    {
        $dto = ReturnTransaction::fromArray([
            'transaction_type' => 'reversal-some-future-fee',
        ]);

        $this->assertNull($dto->transactionType);
        $this->assertSame('reversal-some-future-fee', $dto->transactionTypeRaw);
    }

    #[Test]
    public function it_defaults_missing_fields_to_null(): void
    {
        $dto = ReturnTransaction::fromArray([]);

        $this->assertNull($dto->transactionType);
        $this->assertNull($dto->transactionTypeRaw);
        $this->assertNull($dto->amountInclVat);
    }
}
