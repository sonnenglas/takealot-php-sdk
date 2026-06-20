<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Dto;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Dto\OfferCharges;

final class OfferChargesTest extends TestCase
{
    #[Test]
    public function it_maps_every_field(): void
    {
        $dto = OfferCharges::fromArray([
            'order_type' => 'in_stock',
            'estimated_success_fee' => 5.0,
            'estimated_fulfilment_fee' => 25.5,
            'product_cost' => 150,
            'estimated_shipping_cost' => 45,
            'other_costs' => 5,
        ]);

        $this->assertSame('in_stock', $dto->orderType);
        $this->assertSame(5.0, $dto->estimatedSuccessFee);
        $this->assertSame(25.5, $dto->estimatedFulfilmentFee);
        $this->assertSame(150.0, $dto->productCost);
        $this->assertSame(45.0, $dto->estimatedShippingCost);
        $this->assertSame(5.0, $dto->otherCosts);
    }

    #[Test]
    public function it_defaults_missing_fields_to_null(): void
    {
        $dto = OfferCharges::fromArray([]);

        $this->assertNull($dto->orderType);
        $this->assertNull($dto->estimatedSuccessFee);
        $this->assertNull($dto->estimatedFulfilmentFee);
        $this->assertNull($dto->productCost);
        $this->assertNull($dto->estimatedShippingCost);
        $this->assertNull($dto->otherCosts);
    }
}
