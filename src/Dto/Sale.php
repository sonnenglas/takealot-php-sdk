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
        public int $orderItemId,
        public int $orderId,
        public string $orderDate,
        public string $saleStatus,
        public int $offerId,
        public int $tsinId,
        public string $sku,
        public int $sellingPrice,
        public int $quantity,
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
            orderItemId: self::requireInt($data, 'order_item_id'),
            orderId: self::requireInt($data, 'order_id'),
            orderDate: self::requireString($data, 'order_date'),
            saleStatus: self::requireString($data, 'sale_status'),
            offerId: self::requireInt($data, 'offer_id'),
            tsinId: self::requireInt($data, 'tsin_id'),
            sku: self::requireString($data, 'sku'),
            sellingPrice: self::requireInt($data, 'selling_price'),
            quantity: self::requireInt($data, 'quantity'),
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
