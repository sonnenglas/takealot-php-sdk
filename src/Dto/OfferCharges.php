<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Dto;

use Sonnenglas\Takealot\Dto\Concerns\HydratesFromArray;

/**
 * Charges associated with an offer, including various fees for different order
 * types and cost breakdowns.
 */
final readonly class OfferCharges
{
    use HydratesFromArray;

    public function __construct(
        public ?string $orderType = null,
        public ?float $estimatedSuccessFee = null,
        public ?float $estimatedFulfilmentFee = null,
        public ?float $productCost = null,
        public ?float $estimatedShippingCost = null,
        public ?float $otherCosts = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            orderType: self::optionalString($data, 'order_type'),
            estimatedSuccessFee: self::optionalFloat($data, 'estimated_success_fee'),
            estimatedFulfilmentFee: self::optionalFloat($data, 'estimated_fulfilment_fee'),
            productCost: self::optionalFloat($data, 'product_cost'),
            estimatedShippingCost: self::optionalFloat($data, 'estimated_shipping_cost'),
            otherCosts: self::optionalFloat($data, 'other_costs'),
        );
    }
}
