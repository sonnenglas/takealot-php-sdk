<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Dto;

use Sonnenglas\Takealot\Dto\Concerns\HydratesFromArray;
use Sonnenglas\Takealot\Enums\TransactionType;

/**
 * A financial transaction associated with a seller return, such as a refund or
 * fee adjustment. These are the inline transaction objects nested within a
 * {@see SellerReturn}.
 *
 * The raw `transaction_type` string is preserved in
 * {@see self::$transactionTypeRaw} so unknown or newly-introduced API values are
 * never lost for accounting, even when {@see self::$transactionType} is `null`.
 */
final readonly class ReturnTransaction
{
    use HydratesFromArray;

    public function __construct(
        public ?TransactionType $transactionType = null,
        public ?string $transactionTypeRaw = null,
        public ?float $amountInclVat = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $type = self::optionalString($data, 'transaction_type');

        return new self(
            transactionType: $type !== null && $type !== '' ? TransactionType::tryFrom($type) : null,
            transactionTypeRaw: $type,
            amountInclVat: self::optionalFloat($data, 'amount_incl_vat'),
        );
    }
}
