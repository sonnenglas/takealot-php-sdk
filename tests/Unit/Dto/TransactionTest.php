<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Dto;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Dto\Transaction;
use Sonnenglas\Takealot\Dto\TransactionReference;
use Sonnenglas\Takealot\Enums\TransactionType;

final class TransactionTest extends TestCase
{
    #[Test]
    public function it_maps_every_field_and_parses_type(): void
    {
        $dto = Transaction::fromArray([
            'transaction_id' => 12345,
            'transaction_type' => 'charge-subscription-fee',
            'amount_incl_vat' => 115,
            'vat_multiplier' => 0.15,
            'created_at' => '2024-01-15T12:34:56+02:00',
            'references' => [
                'order_id' => 9876543,
                'offer_id' => 123456,
            ],
        ]);

        $this->assertSame(12345, $dto->transactionId);
        $this->assertSame(TransactionType::ChargeSubscriptionFee, $dto->transactionType);
        $this->assertSame('charge-subscription-fee', $dto->transactionTypeRaw);
        $this->assertSame(115.0, $dto->amountInclVat);
        $this->assertSame(0.15, $dto->vatMultiplier);
        $this->assertSame('2024-01-15T12:34:56+02:00', $dto->createdAt);
        $this->assertInstanceOf(TransactionReference::class, $dto->references);
        $this->assertSame(9876543, $dto->references->orderId);
        $this->assertSame(123456, $dto->references->offerId);
    }

    #[Test]
    public function it_defaults_everything_but_transaction_id(): void
    {
        $dto = Transaction::fromArray(['transaction_id' => 7]);

        $this->assertSame(7, $dto->transactionId);
        $this->assertNull($dto->transactionType);
        $this->assertNull($dto->transactionTypeRaw);
        $this->assertNull($dto->amountInclVat);
        $this->assertNull($dto->vatMultiplier);
        $this->assertNull($dto->createdAt);
        $this->assertNull($dto->references);
    }

    #[Test]
    public function it_hydrates_a_partial_fields_subset_without_throwing(): void
    {
        // The API supports `fields=` subsetting and marks no field required, so a
        // row missing the transaction_id identity must hydrate it to null, not throw.
        $dto = Transaction::fromArray([
            'amount_incl_vat' => 50,
            'created_at' => '2024-01-15T12:34:56+02:00',
        ]);

        $this->assertNull($dto->transactionId);
        $this->assertSame(50.0, $dto->amountInclVat);
        $this->assertSame('2024-01-15T12:34:56+02:00', $dto->createdAt);
    }

    #[Test]
    public function it_preserves_raw_type_when_enum_is_unknown(): void
    {
        $dto = Transaction::fromArray([
            'transaction_id' => 1,
            'transaction_type' => 'charge-some-future-fee',
        ]);

        $this->assertNull($dto->transactionType);
        $this->assertSame('charge-some-future-fee', $dto->transactionTypeRaw);
    }
}
