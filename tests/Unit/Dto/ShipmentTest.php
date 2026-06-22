<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Dto;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Dto\Shipment;
use Sonnenglas\Takealot\Dto\ShipmentItem;
use Sonnenglas\Takealot\Enums\PurchaseOrderState;
use Sonnenglas\Takealot\Enums\Region;
use Sonnenglas\Takealot\Enums\ShipmentType;

final class ShipmentTest extends TestCase
{
    #[Test]
    public function it_maps_every_field_and_hydrates_items(): void
    {
        $dto = Shipment::fromArray([
            'shipment_id' => 12345,
            'reference' => 'PO-2987543-07/12/2025-JHB-1',
            'destination_region' => 'JHB',
            'shipped' => false,
            'archived' => false,
            'purchase_order_number' => 2987543,
            'cancelled' => false,
            'due_date' => '2025-07-15',
            'created_at' => '2025-07-01T10:30:00+02:00',
            'due_date_last_modified' => '2025-06-01T10:30:00+02:00',
            'date_unloaded' => '2025-08-01T10:30:00+02:00',
            'destination_facility_id' => 6,
            'shipment_type' => 'replenishment',
            'purchase_order_state' => 'shipped',
            'tracking_info' => 'Carrier: DHL, Tracking Number: 123456789',
            'shipment_items' => [
                ['shipment_item_id' => 34567, 'offer_id' => 123456],
            ],
        ]);

        $this->assertSame(12345, $dto->shipmentId);
        $this->assertSame('PO-2987543-07/12/2025-JHB-1', $dto->reference);
        $this->assertSame(Region::Jhb, $dto->destinationRegion);
        $this->assertFalse($dto->shipped);
        $this->assertFalse($dto->archived);
        $this->assertSame(2987543, $dto->purchaseOrderNumber);
        $this->assertFalse($dto->cancelled);
        $this->assertSame('2025-07-15', $dto->dueDate);
        $this->assertSame('2025-07-01T10:30:00+02:00', $dto->createdAt);
        $this->assertSame('2025-06-01T10:30:00+02:00', $dto->dueDateLastModified);
        $this->assertSame('2025-08-01T10:30:00+02:00', $dto->dateUnloaded);
        $this->assertSame(6, $dto->destinationFacilityId);
        $this->assertSame(ShipmentType::Replenishment, $dto->shipmentType);
        $this->assertSame(PurchaseOrderState::Shipped, $dto->purchaseOrderState);
        $this->assertSame('Carrier: DHL, Tracking Number: 123456789', $dto->trackingInfo);

        $this->assertCount(1, $dto->shipmentItems);
        $this->assertInstanceOf(ShipmentItem::class, $dto->shipmentItems[0]);
        $this->assertSame(34567, $dto->shipmentItems[0]->shipmentItemId);
    }

    #[Test]
    public function it_hydrates_from_shipment_id_and_defaults_the_rest(): void
    {
        $dto = Shipment::fromArray(['shipment_id' => 1]);

        $this->assertSame(1, $dto->shipmentId);
        $this->assertNull($dto->destinationRegion);
        $this->assertNull($dto->shipmentType);
        $this->assertNull($dto->purchaseOrderState);
        $this->assertSame([], $dto->shipmentItems);
    }

    #[Test]
    public function it_hydrates_a_partial_fields_subset_without_throwing(): void
    {
        // The API supports `fields=` subsetting and marks no field required, so a
        // row missing the shipment_id identity must hydrate it to null, not throw.
        $dto = Shipment::fromArray([
            'reference' => 'PO-1',
            'shipped' => true,
        ]);

        $this->assertNull($dto->shipmentId);
        $this->assertSame('PO-1', $dto->reference);
        $this->assertTrue($dto->shipped);
    }
}
