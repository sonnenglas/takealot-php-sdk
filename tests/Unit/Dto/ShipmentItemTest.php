<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Dto;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Dto\ShipmentItem;
use Sonnenglas\Takealot\Enums\ShipmentType;

final class ShipmentItemTest extends TestCase
{
    #[Test]
    public function it_maps_every_field_and_parses_type(): void
    {
        $dto = ShipmentItem::fromArray([
            'shipment_item_id' => 34567,
            'offer_id' => 123456,
            'due_date' => '2023-01-01T00:00:00Z',
            'cancelled' => false,
            'shipment_item_type' => 'replenishment',
            'quantity_required' => 100,
            'quantity_sending' => 100,
            'purchase_order_quantity_received' => 50,
            'purchase_order_quantity_damaged' => 5,
            'created_at' => '2025-07-01T10:30:00+02:00',
            'due_date_last_modified' => '2025-06-01T10:30:00+02:00',
        ]);

        $this->assertSame(34567, $dto->shipmentItemId);
        $this->assertSame(123456, $dto->offerId);
        $this->assertSame('2023-01-01T00:00:00Z', $dto->dueDate);
        $this->assertFalse($dto->cancelled);
        $this->assertSame(ShipmentType::Replenishment, $dto->shipmentItemType);
        $this->assertSame(100, $dto->quantityRequired);
        $this->assertSame(100, $dto->quantitySending);
        $this->assertSame(50, $dto->purchaseOrderQuantityReceived);
        $this->assertSame(5, $dto->purchaseOrderQuantityDamaged);
        $this->assertSame('2025-07-01T10:30:00+02:00', $dto->createdAt);
        $this->assertSame('2025-06-01T10:30:00+02:00', $dto->dueDateLastModified);
    }

    #[Test]
    public function it_defaults_missing_fields_to_null(): void
    {
        $dto = ShipmentItem::fromArray([]);

        $this->assertNull($dto->shipmentItemId);
        $this->assertNull($dto->offerId);
        $this->assertNull($dto->shipmentItemType);
        $this->assertNull($dto->quantityRequired);
    }
}
