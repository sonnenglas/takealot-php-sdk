<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Tests\Unit\Dto;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sonnenglas\Takealot\Dto\Offer;
use Sonnenglas\Takealot\Dto\OfferCharges;
use Sonnenglas\Takealot\Dto\ReplenishmentBlock;
use Sonnenglas\Takealot\Dto\SellerWarehouseStock;
use Sonnenglas\Takealot\Dto\TakealotRegionStock;
use Sonnenglas\Takealot\Enums\OfferStatus;
use Sonnenglas\Takealot\Enums\Region;

final class OfferTest extends TestCase
{
    #[Test]
    public function it_maps_all_scalar_fields_and_parses_status(): void
    {
        $dto = Offer::fromArray($this->fullRow());

        $this->assertSame(123456, $dto->offerId);
        $this->assertSame(23456789, $dto->tsinId);
        $this->assertSame('SKU-1', $dto->sku);
        $this->assertSame('MPTALX12345678-9', $dto->barcode);
        $this->assertSame('9902198765432', $dto->productLabel);
        $this->assertSame(345, $dto->sellingPrice);
        $this->assertSame(399, $dto->rrp);
        $this->assertSame(3, $dto->minimumLeadtimeDays);
        $this->assertSame(OfferStatus::Buyable, $dto->status);
        $this->assertSame('Apple iPhone 13 Pro Max', $dto->title);
        $this->assertSame(15.5, $dto->discountPercentage);
        $this->assertTrue($dto->storageFeeEligible);
        $this->assertSame('2024-01-15T12:34:56+02:00', $dto->createdAt);
        $this->assertSame('2025-01-15T12:34:56+02:00', $dto->updatedAt);
        $this->assertFalse($dto->affectedByVacation);
        $this->assertFalse($dto->disabledBySeller);
        $this->assertFalse($dto->disabledByTakealot);
        $this->assertSame(12.5, $dto->conversionPercentage30Days);
        $this->assertSame(10.2, $dto->conversionPercentagePrevious30Days);
        $this->assertSame(1500, $dto->pageViews30Days);
        $this->assertSame(7, $dto->quantityReturned30Days);
        $this->assertSame('New', $dto->condition);
        $this->assertSame('https://images.example.com/image.jpg', $dto->imageUrl);
        $this->assertSame(98765, $dto->productlineId);
        $this->assertSame(15.5, $dto->widthCm);
        $this->assertSame(25.1, $dto->lengthCm);
        $this->assertSame(10.2, $dto->heightCm);
        $this->assertSame(345.8, $dto->weightGrams);
        $this->assertTrue($dto->isConveyable);
        $this->assertSame(1499, $dto->benchmarkPrice);
        $this->assertSame(250, $dto->totalWishlist);
        $this->assertSame(159, $dto->wishlist30Days);
        $this->assertSame(85, $dto->listingQuality);
    }

    #[Test]
    public function it_hydrates_nested_arrays(): void
    {
        $dto = Offer::fromArray($this->fullRow());

        $this->assertCount(1, $dto->sellerWarehouseStock);
        $this->assertInstanceOf(SellerWarehouseStock::class, $dto->sellerWarehouseStock[0]);
        $this->assertSame(1234, $dto->sellerWarehouseStock[0]->sellerWarehouseId);

        $this->assertCount(1, $dto->takealotWarehouseStock);
        $this->assertInstanceOf(TakealotRegionStock::class, $dto->takealotWarehouseStock[0]);
        $this->assertSame(Region::Jhb, $dto->takealotWarehouseStock[0]->region);

        $this->assertCount(1, $dto->offerCharges);
        $this->assertInstanceOf(OfferCharges::class, $dto->offerCharges[0]);
        $this->assertSame('in_stock', $dto->offerCharges[0]->orderType);

        $this->assertCount(1, $dto->replenishmentBlocks);
        $this->assertInstanceOf(ReplenishmentBlock::class, $dto->replenishmentBlocks[0]);
        $this->assertTrue($dto->replenishmentBlocks[0]->isReplenBlocked);
    }

    #[Test]
    public function it_requires_only_offer_id_and_defaults_the_rest(): void
    {
        $dto = Offer::fromArray(['offer_id' => 999]);

        $this->assertSame(999, $dto->offerId);
        $this->assertNull($dto->sku);
        $this->assertNull($dto->status);
        $this->assertSame([], $dto->sellerWarehouseStock);
        $this->assertSame([], $dto->takealotWarehouseStock);
        $this->assertSame([], $dto->offerCharges);
        $this->assertSame([], $dto->replenishmentBlocks);
    }

    #[Test]
    public function it_yields_null_status_for_unknown_value(): void
    {
        $dto = Offer::fromArray(['offer_id' => 1, 'status' => 'future_status']);

        $this->assertNull($dto->status);
    }

    /**
     * @return array<string, mixed>
     */
    private function fullRow(): array
    {
        return [
            'offer_id' => 123456,
            'tsin_id' => 23456789,
            'sku' => 'SKU-1',
            'barcode' => 'MPTALX12345678-9',
            'product_label' => '9902198765432',
            'selling_price' => 345,
            'rrp' => 399,
            'minimum_leadtime_days' => 3,
            'status' => 'buyable',
            'title' => 'Apple iPhone 13 Pro Max',
            'discount_percentage' => 15.5,
            'storage_fee_eligible' => true,
            'created_at' => '2024-01-15T12:34:56+02:00',
            'updated_at' => '2025-01-15T12:34:56+02:00',
            'affected_by_vacation' => false,
            'disabled_by_seller' => false,
            'disabled_by_takealot' => false,
            'conversion_percentage_30_days' => 12.5,
            'conversion_percentage_previous_30_days' => 10.2,
            'page_views_30_days' => 1500,
            'quantity_returned_30_days' => 7,
            'condition' => 'New',
            'image_url' => 'https://images.example.com/image.jpg',
            'productline_id' => 98765,
            'width_cm' => 15.5,
            'length_cm' => 25.1,
            'height_cm' => 10.2,
            'weight_grams' => 345.8,
            'is_conveyable' => true,
            'benchmark_price' => 1499,
            'total_wishlist' => 250,
            'wishlist_30_days' => 159,
            'listing_quality' => 85,
            'seller_warehouse_stock' => [
                ['seller_warehouse_id' => 1234, 'quantity_available' => 100],
            ],
            'takealot_warehouse_stock' => [
                ['region' => 'JHB', 'quantity_available' => 100, 'stock_on_way' => 50],
            ],
            'offer_charges' => [
                ['order_type' => 'in_stock', 'estimated_fulfilment_fee' => 25.5],
            ],
            'replenishment_blocks' => [
                ['region' => 'CPT', 'is_replen_blocked' => true, 'replen_block_max_qty' => 50],
            ],
        ];
    }
}
