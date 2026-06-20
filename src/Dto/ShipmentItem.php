<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Dto;

use Sonnenglas\Takealot\Dto\Concerns\HydratesFromArray;
use Sonnenglas\Takealot\Enums\ShipmentType;

/**
 * A single item included in a {@see Shipment}.
 */
final readonly class ShipmentItem
{
    use HydratesFromArray;

    public function __construct(
        public ?int $shipmentItemId = null,
        public ?int $offerId = null,
        public ?string $dueDate = null,
        public ?bool $cancelled = null,
        public ?ShipmentType $shipmentItemType = null,
        public ?int $quantityRequired = null,
        public ?int $quantitySending = null,
        public ?int $purchaseOrderQuantityReceived = null,
        public ?int $purchaseOrderQuantityDamaged = null,
        public ?string $createdAt = null,
        public ?string $dueDateLastModified = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $type = self::optionalString($data, 'shipment_item_type');

        return new self(
            shipmentItemId: self::optionalInt($data, 'shipment_item_id'),
            offerId: self::optionalInt($data, 'offer_id'),
            dueDate: self::optionalString($data, 'due_date'),
            cancelled: self::optionalBool($data, 'cancelled'),
            shipmentItemType: $type !== null && $type !== '' ? ShipmentType::tryFrom($type) : null,
            quantityRequired: self::optionalInt($data, 'quantity_required'),
            quantitySending: self::optionalInt($data, 'quantity_sending'),
            purchaseOrderQuantityReceived: self::optionalInt($data, 'purchase_order_quantity_received'),
            purchaseOrderQuantityDamaged: self::optionalInt($data, 'purchase_order_quantity_damaged'),
            createdAt: self::optionalString($data, 'created_at'),
            dueDateLastModified: self::optionalString($data, 'due_date_last_modified'),
        );
    }
}
