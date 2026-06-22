<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Dto;

use Sonnenglas\Takealot\Dto\Concerns\HydratesFromArray;
use Sonnenglas\Takealot\Enums\PurchaseOrderState;
use Sonnenglas\Takealot\Enums\Region;
use Sonnenglas\Takealot\Enums\ShipmentType;

/**
 * A shipment represents a collection of items being sent from the seller to a
 * designated Takealot warehouse or facility.
 */
final readonly class Shipment
{
    use HydratesFromArray;

    /**
     * @param list<ShipmentItem> $shipmentItems
     */
    public function __construct(
        public ?int $shipmentId = null,
        public ?string $reference = null,
        public ?Region $destinationRegion = null,
        public ?bool $shipped = null,
        public ?bool $archived = null,
        public ?int $purchaseOrderNumber = null,
        public ?bool $cancelled = null,
        public ?string $dueDate = null,
        public ?string $createdAt = null,
        public ?string $dueDateLastModified = null,
        public ?string $dateUnloaded = null,
        public ?int $destinationFacilityId = null,
        public ?ShipmentType $shipmentType = null,
        public ?PurchaseOrderState $purchaseOrderState = null,
        public ?string $trackingInfo = null,
        public array $shipmentItems = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $region = self::optionalString($data, 'destination_region');
        $type = self::optionalString($data, 'shipment_type');
        $state = self::optionalString($data, 'purchase_order_state');

        return new self(
            shipmentId: self::optionalInt($data, 'shipment_id'),
            reference: self::optionalString($data, 'reference'),
            destinationRegion: $region !== null && $region !== '' ? Region::tryFrom($region) : null,
            shipped: self::optionalBool($data, 'shipped'),
            archived: self::optionalBool($data, 'archived'),
            purchaseOrderNumber: self::optionalInt($data, 'purchase_order_number'),
            cancelled: self::optionalBool($data, 'cancelled'),
            dueDate: self::optionalString($data, 'due_date'),
            createdAt: self::optionalString($data, 'created_at'),
            dueDateLastModified: self::optionalString($data, 'due_date_last_modified'),
            dateUnloaded: self::optionalString($data, 'date_unloaded'),
            destinationFacilityId: self::optionalInt($data, 'destination_facility_id'),
            shipmentType: $type !== null && $type !== '' ? ShipmentType::tryFrom($type) : null,
            purchaseOrderState: $state !== null && $state !== '' ? PurchaseOrderState::tryFrom($state) : null,
            trackingInfo: self::optionalString($data, 'tracking_info'),
            shipmentItems: array_map(
                static fn (array $r): ShipmentItem => ShipmentItem::fromArray($r),
                self::listOfArrays($data, 'shipment_items'),
            ),
        );
    }
}
