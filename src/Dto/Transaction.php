<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Dto;

use Sonnenglas\Takealot\Dto\Concerns\HydratesFromArray;
use Sonnenglas\Takealot\Enums\TransactionType;

/**
 * A single financial ledger transaction.
 *
 * The raw `transaction_type` string is preserved in {@see self::$transactionTypeRaw}
 * so that unknown or newly-introduced API values are never lost for accounting,
 * even when {@see self::$transactionType} is `null` (unmapped enum case).
 */
final readonly class Transaction
{
    use HydratesFromArray;

    public function __construct(
        public ?int $transactionId = null,
        public ?TransactionType $transactionType = null,
        public ?string $transactionTypeRaw = null,
        public ?float $amountInclVat = null,
        public ?float $vatMultiplier = null,
        public ?string $createdAt = null,
        public ?TransactionReference $references = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $type = self::optionalString($data, 'transaction_type');
        $references = self::optionalAssocArray($data, 'references');

        return new self(
            transactionId: self::optionalInt($data, 'transaction_id'),
            transactionType: $type !== null && $type !== '' ? TransactionType::tryFrom($type) : null,
            transactionTypeRaw: $type,
            amountInclVat: self::optionalFloat($data, 'amount_incl_vat'),
            vatMultiplier: self::optionalFloat($data, 'vat_multiplier'),
            createdAt: self::optionalString($data, 'created_at'),
            references: $references !== null ? TransactionReference::fromArray($references) : null,
        );
    }
}
