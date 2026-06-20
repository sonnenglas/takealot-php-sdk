<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Dto;

use Sonnenglas\Takealot\Dto\Concerns\HydratesFromArray;

/**
 * The references associated with a transaction, providing context such as order,
 * offer, return or purchase-order identifiers.
 */
final readonly class TransactionReference
{
    use HydratesFromArray;

    public function __construct(
        public ?int $orderItemId = null,
        public ?int $orderId = null,
        public ?string $rule = null,
        public ?int $offerId = null,
        public ?int $itemQuantity = null,
        public ?string $manualReference = null,
        public ?string $returnReferenceNumber = null,
        public ?int $purchaseOrderNumber = null,
        public ?int $removalOrderItemId = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            orderItemId: self::optionalInt($data, 'order_item_id'),
            orderId: self::optionalInt($data, 'order_id'),
            rule: self::optionalString($data, 'rule'),
            offerId: self::optionalInt($data, 'offer_id'),
            itemQuantity: self::optionalInt($data, 'item_quantity'),
            manualReference: self::optionalString($data, 'manual_reference'),
            returnReferenceNumber: self::optionalString($data, 'return_reference_number'),
            purchaseOrderNumber: self::optionalInt($data, 'purchase_order_number'),
            removalOrderItemId: self::optionalInt($data, 'removal_order_item_id'),
        );
    }
}
