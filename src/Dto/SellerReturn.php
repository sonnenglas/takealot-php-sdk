<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Dto;

use Sonnenglas\Takealot\Dto\Concerns\HydratesFromArray;
use Sonnenglas\Takealot\Enums\Region;
use Sonnenglas\Takealot\Enums\ReturnReason;

/**
 * A seller return represents a product returned by a customer to the seller. It
 * includes the reason for return, the outcome of the return process, associated
 * transactions and relevant product information.
 *
 * The raw `return_reason` string is preserved in {@see self::$returnReasonRaw} so
 * unknown or newly-introduced API values are never lost, even when
 * {@see self::$returnReason} is `null` (unmapped enum case).
 */
final readonly class SellerReturn
{
    use HydratesFromArray;

    /**
     * @param list<ReturnOutcome> $outcomes
     * @param list<ReturnTransaction> $transactions
     */
    public function __construct(
        public ?int $sellerReturnId = null,
        public ?int $orderId = null,
        public ?int $offerId = null,
        public ?int $tsinId = null,
        public ?string $returnReferenceNumber = null,
        public ?string $sku = null,
        public ?Region $returnRegion = null,
        public ?int $quantity = null,
        public ?string $returnDate = null,
        public ?ReturnReason $returnReason = null,
        public ?string $returnReasonRaw = null,
        public array $outcomes = [],
        public array $transactions = [],
        public ?string $customerComment = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $region = self::optionalString($data, 'return_region');
        $reason = self::optionalString($data, 'return_reason');

        return new self(
            sellerReturnId: self::optionalInt($data, 'seller_return_id'),
            orderId: self::optionalInt($data, 'order_id'),
            offerId: self::optionalInt($data, 'offer_id'),
            tsinId: self::optionalInt($data, 'tsin_id'),
            returnReferenceNumber: self::optionalString($data, 'return_reference_number'),
            sku: self::optionalString($data, 'sku'),
            returnRegion: $region !== null && $region !== '' ? Region::tryFrom($region) : null,
            quantity: self::optionalInt($data, 'quantity'),
            returnDate: self::optionalString($data, 'return_date'),
            returnReason: $reason !== null && $reason !== '' ? ReturnReason::tryFrom($reason) : null,
            returnReasonRaw: $reason,
            outcomes: array_map(
                static fn (array $r): ReturnOutcome => ReturnOutcome::fromArray($r),
                self::listOfArrays($data, 'outcomes'),
            ),
            transactions: array_map(
                static fn (array $r): ReturnTransaction => ReturnTransaction::fromArray($r),
                self::listOfArrays($data, 'transactions'),
            ),
            customerComment: self::optionalString($data, 'customer_comment'),
        );
    }
}
