<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Dto;

use Sonnenglas\Takealot\Dto\Concerns\HydratesFromArray;

/**
 * Disbursement information containing the seller's balance details. The balance
 * breakdown is nested under the `balances` key of the API response.
 */
final readonly class DisbursementInformation
{
    use HydratesFromArray;

    public function __construct(
        public ?Balances $balances = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $balances = self::optionalAssocArray($data, 'balances');

        return new self(
            balances: $balances !== null ? Balances::fromArray($balances) : null,
        );
    }
}
