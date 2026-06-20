<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Dto;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Dto\TransactionReference;

final class TransactionReferenceTest extends TestCase
{
    #[Test]
    public function it_maps_every_field(): void
    {
        $dto = TransactionReference::fromArray([
            'order_item_id' => 12345678,
            'order_id' => 9876543,
            'rule' => 'Fulfilment Fee: Light, Standard',
            'offer_id' => 123456,
            'item_quantity' => 2,
            'manual_reference' => 'Customer requested a refund for 2 items',
            'return_reference_number' => 'RRN-QBYQ7-E67K',
            'purchase_order_number' => 65432,
            'removal_order_item_id' => 12345,
        ]);

        $this->assertSame(12345678, $dto->orderItemId);
        $this->assertSame(9876543, $dto->orderId);
        $this->assertSame('Fulfilment Fee: Light, Standard', $dto->rule);
        $this->assertSame(123456, $dto->offerId);
        $this->assertSame(2, $dto->itemQuantity);
        $this->assertSame('Customer requested a refund for 2 items', $dto->manualReference);
        $this->assertSame('RRN-QBYQ7-E67K', $dto->returnReferenceNumber);
        $this->assertSame(65432, $dto->purchaseOrderNumber);
        $this->assertSame(12345, $dto->removalOrderItemId);
    }

    #[Test]
    public function it_defaults_missing_fields_to_null(): void
    {
        $dto = TransactionReference::fromArray([]);

        $this->assertNull($dto->orderItemId);
        $this->assertNull($dto->orderId);
        $this->assertNull($dto->rule);
        $this->assertNull($dto->offerId);
        $this->assertNull($dto->itemQuantity);
        $this->assertNull($dto->manualReference);
        $this->assertNull($dto->returnReferenceNumber);
        $this->assertNull($dto->purchaseOrderNumber);
        $this->assertNull($dto->removalOrderItemId);
    }
}
