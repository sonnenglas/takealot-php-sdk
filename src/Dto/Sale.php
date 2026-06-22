<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Dto;

use Sonnenglas\Takealot\Dto\Concerns\HydratesFromArray;

/**
 * A single item sold to a customer (one order line). Grouping multiple sales by
 * {@see self::$orderId} reconstructs a complete customer order.
 *
 * Note: `sellingPrice` is an integer amount in whole South African Rand, while
 * the fee fields are decimal amounts.
 */
final readonly class Sale
{
    use HydratesFromArray;

    public function __construct(
        public ?int $orderItemId = null,
        public ?int $orderId = null,
        public ?string $orderDate = null,
        public ?string $saleStatus = null,
        public ?int $offerId = null,
        public ?int $tsinId = null,
        public ?string $sku = null,
        public ?int $sellingPrice = null,
        public ?int $quantity = null,
        public ?float $successFee = null,
        public ?float $fulfillmentFee = null,
        public ?float $courierCollectionFee = null,
        public ?float $totalFees = null,
        public ?float $stockTransferFee = null,
        public ?string $salesRegion = null,
        public ?string $stockSourceRegion = null,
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
            orderDate: self::optionalString($data, 'order_date'),
            saleStatus: self::optionalString($data, 'sale_status'),
            offerId: self::optionalInt($data, 'offer_id'),
            tsinId: self::optionalInt($data, 'tsin_id'),
            sku: self::optionalString($data, 'sku'),
            sellingPrice: self::optionalInt($data, 'selling_price'),
            quantity: self::optionalInt($data, 'quantity'),
            successFee: self::optionalFloat($data, 'success_fee'),
            fulfillmentFee: self::optionalFloat($data, 'fulfillment_fee'),
            courierCollectionFee: self::optionalFloat($data, 'courier_collection_fee'),
            totalFees: self::optionalFloat($data, 'total_fees'),
            stockTransferFee: self::optionalFloat($data, 'stock_transfer_fee'),
            salesRegion: self::optionalString($data, 'sales_region'),
            stockSourceRegion: self::optionalString($data, 'stock_source_region'),
        );
    }
}
