<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Dto;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Dto\ReturnOutcome;
use Sonnenglas\Takealot\Dto\ReturnTransaction;
use Sonnenglas\Takealot\Dto\SellerReturn;
use Sonnenglas\Takealot\Enums\Region;
use Sonnenglas\Takealot\Enums\ReturnOutcomeStatus;
use Sonnenglas\Takealot\Enums\ReturnReason;
use Sonnenglas\Takealot\Enums\TransactionType;

final class SellerReturnTest extends TestCase
{
    #[Test]
    public function it_maps_every_field_and_hydrates_nested_arrays(): void
    {
        $dto = SellerReturn::fromArray($this->fullRow());

        $this->assertSame(12345, $dto->sellerReturnId);
        $this->assertSame(9876543, $dto->orderId);
        $this->assertSame(123456, $dto->offerId);
        $this->assertSame(23456789, $dto->tsinId);
        $this->assertSame('RRN-QBYQ7-E67K', $dto->returnReferenceNumber);
        $this->assertSame('SKU-1', $dto->sku);
        $this->assertSame(Region::Jhb, $dto->returnRegion);
        $this->assertSame(1, $dto->quantity);
        $this->assertSame('2024-05-15', $dto->returnDate);
        $this->assertSame(ReturnReason::DefectiveOrDamaged, $dto->returnReason);
        $this->assertSame('defective_or_damaged', $dto->returnReasonRaw);
        $this->assertSame('The product was defective.', $dto->customerComment);

        $this->assertCount(1, $dto->outcomes);
        $this->assertInstanceOf(ReturnOutcome::class, $dto->outcomes[0]);
        $this->assertSame(ReturnOutcomeStatus::SellableStock, $dto->outcomes[0]->status);

        $this->assertCount(1, $dto->transactions);
        $this->assertInstanceOf(ReturnTransaction::class, $dto->transactions[0]);
        $this->assertSame(TransactionType::ReversalSuccessFee, $dto->transactions[0]->transactionType);
        $this->assertSame(115.0, $dto->transactions[0]->amountInclVat);
    }

    #[Test]
    public function it_hydrates_from_identity_fields_and_defaults_the_rest(): void
    {
        $dto = SellerReturn::fromArray([
            'seller_return_id' => 1,
            'order_id' => 2,
        ]);

        $this->assertSame(1, $dto->sellerReturnId);
        $this->assertSame(2, $dto->orderId);
        $this->assertNull($dto->returnReason);
        $this->assertNull($dto->returnReasonRaw);
        $this->assertNull($dto->returnRegion);
        $this->assertSame([], $dto->outcomes);
        $this->assertSame([], $dto->transactions);
    }

    #[Test]
    public function it_hydrates_a_partial_fields_subset_without_throwing(): void
    {
        // The API supports `fields=` subsetting and marks no field required, so a
        // row missing the identity keys must hydrate them to null, not throw.
        $dto = SellerReturn::fromArray([
            'sku' => 'SKU-9',
            'quantity' => 3,
        ]);

        $this->assertNull($dto->sellerReturnId);
        $this->assertNull($dto->orderId);
        $this->assertSame('SKU-9', $dto->sku);
        $this->assertSame(3, $dto->quantity);
    }

    #[Test]
    public function it_preserves_raw_reason_when_enum_is_unknown(): void
    {
        $dto = SellerReturn::fromArray([
            'seller_return_id' => 1,
            'order_id' => 2,
            'return_reason' => 'some_future_reason',
        ]);

        $this->assertNull($dto->returnReason);
        $this->assertSame('some_future_reason', $dto->returnReasonRaw);
    }

    /**
     * @return array<string, mixed>
     */
    private function fullRow(): array
    {
        return [
            'seller_return_id' => 12345,
            'order_id' => 9876543,
            'offer_id' => 123456,
            'tsin_id' => 23456789,
            'return_reference_number' => 'RRN-QBYQ7-E67K',
            'sku' => 'SKU-1',
            'return_region' => 'JHB',
            'quantity' => 1,
            'return_date' => '2024-05-15',
            'return_reason' => 'defective_or_damaged',
            'customer_comment' => 'The product was defective.',
            'outcomes' => [
                ['outcome_id' => 1, 'status' => 'sellable_stock'],
            ],
            'transactions' => [
                ['transaction_type' => 'reversal-success-fee', 'amount_incl_vat' => 115],
            ],
        ];
    }
}
