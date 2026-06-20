<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Dto;

use Sonnenglas\Takealot\Dto\Concerns\HydratesFromArray;
use Sonnenglas\Takealot\Enums\OfferStatus;

/**
 * An offer represents a specific product available for sale on the Takealot
 * platform, uniquely identified by {@see self::$offerId}. It includes pricing,
 * stock availability and other details. Stock and charge arrays are only
 * populated when explicitly requested.
 *
 * Note: `sellingPrice`, `rrp`, `benchmarkPrice` are integer amounts in whole
 * South African Rand.
 */
final readonly class Offer
{
    use HydratesFromArray;

    /**
     * @param list<SellerWarehouseStock> $sellerWarehouseStock
     * @param list<TakealotRegionStock> $takealotWarehouseStock
     * @param list<OfferCharges> $offerCharges
     * @param list<ReplenishmentBlock> $replenishmentBlocks
     */
    public function __construct(
        public int $offerId,
        public ?int $tsinId = null,
        public ?string $sku = null,
        public ?string $barcode = null,
        public ?string $productLabel = null,
        public ?int $sellingPrice = null,
        public ?int $rrp = null,
        public ?int $minimumLeadtimeDays = null,
        public ?OfferStatus $status = null,
        public ?string $title = null,
        public ?float $discountPercentage = null,
        public ?bool $storageFeeEligible = null,
        public ?string $createdAt = null,
        public ?string $updatedAt = null,
        public ?bool $affectedByVacation = null,
        public ?bool $disabledBySeller = null,
        public ?bool $disabledByTakealot = null,
        public ?float $conversionPercentage30Days = null,
        public ?float $conversionPercentagePrevious30Days = null,
        public ?int $pageViews30Days = null,
        public ?int $quantityReturned30Days = null,
        public ?string $condition = null,
        public ?string $imageUrl = null,
        public ?int $productlineId = null,
        public ?float $widthCm = null,
        public ?float $lengthCm = null,
        public ?float $heightCm = null,
        public ?float $weightGrams = null,
        public ?bool $isConveyable = null,
        public ?int $benchmarkPrice = null,
        public ?int $totalWishlist = null,
        public ?int $wishlist30Days = null,
        public ?int $listingQuality = null,
        public array $sellerWarehouseStock = [],
        public array $takealotWarehouseStock = [],
        public array $offerCharges = [],
        public array $replenishmentBlocks = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $status = self::optionalString($data, 'status');

        return new self(
            offerId: self::requireInt($data, 'offer_id'),
            tsinId: self::optionalInt($data, 'tsin_id'),
            sku: self::optionalString($data, 'sku'),
            barcode: self::optionalString($data, 'barcode'),
            productLabel: self::optionalString($data, 'product_label'),
            sellingPrice: self::optionalInt($data, 'selling_price'),
            rrp: self::optionalInt($data, 'rrp'),
            minimumLeadtimeDays: self::optionalInt($data, 'minimum_leadtime_days'),
            status: $status !== null && $status !== '' ? OfferStatus::tryFrom($status) : null,
            title: self::optionalString($data, 'title'),
            discountPercentage: self::optionalFloat($data, 'discount_percentage'),
            storageFeeEligible: self::optionalBool($data, 'storage_fee_eligible'),
            createdAt: self::optionalString($data, 'created_at'),
            updatedAt: self::optionalString($data, 'updated_at'),
            affectedByVacation: self::optionalBool($data, 'affected_by_vacation'),
            disabledBySeller: self::optionalBool($data, 'disabled_by_seller'),
            disabledByTakealot: self::optionalBool($data, 'disabled_by_takealot'),
            conversionPercentage30Days: self::optionalFloat($data, 'conversion_percentage_30_days'),
            conversionPercentagePrevious30Days: self::optionalFloat($data, 'conversion_percentage_previous_30_days'),
            pageViews30Days: self::optionalInt($data, 'page_views_30_days'),
            quantityReturned30Days: self::optionalInt($data, 'quantity_returned_30_days'),
            condition: self::optionalString($data, 'condition'),
            imageUrl: self::optionalString($data, 'image_url'),
            productlineId: self::optionalInt($data, 'productline_id'),
            widthCm: self::optionalFloat($data, 'width_cm'),
            lengthCm: self::optionalFloat($data, 'length_cm'),
            heightCm: self::optionalFloat($data, 'height_cm'),
            weightGrams: self::optionalFloat($data, 'weight_grams'),
            isConveyable: self::optionalBool($data, 'is_conveyable'),
            benchmarkPrice: self::optionalInt($data, 'benchmark_price'),
            totalWishlist: self::optionalInt($data, 'total_wishlist'),
            wishlist30Days: self::optionalInt($data, 'wishlist_30_days'),
            listingQuality: self::optionalInt($data, 'listing_quality'),
            sellerWarehouseStock: array_map(
                static fn (array $r): SellerWarehouseStock => SellerWarehouseStock::fromArray($r),
                self::listOfArrays($data, 'seller_warehouse_stock'),
            ),
            takealotWarehouseStock: array_map(
                static fn (array $r): TakealotRegionStock => TakealotRegionStock::fromArray($r),
                self::listOfArrays($data, 'takealot_warehouse_stock'),
            ),
            offerCharges: array_map(
                static fn (array $r): OfferCharges => OfferCharges::fromArray($r),
                self::listOfArrays($data, 'offer_charges'),
            ),
            replenishmentBlocks: array_map(
                static fn (array $r): ReplenishmentBlock => ReplenishmentBlock::fromArray($r),
                self::listOfArrays($data, 'replenishment_blocks'),
            ),
        );
    }
}
