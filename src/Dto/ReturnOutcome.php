<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Dto;

use Sonnenglas\Takealot\Dto\Concerns\HydratesFromArray;
use Sonnenglas\Takealot\Enums\ReturnOutcomeStatus;

/**
 * The outcome of a seller return, including its current status.
 *
 * The raw `status` string is preserved in {@see self::$statusRaw} so unknown or
 * newly-introduced API values are never lost, even when {@see self::$status} is
 * `null` (unmapped enum case).
 */
final readonly class ReturnOutcome
{
    use HydratesFromArray;

    public function __construct(
        public ?int $outcomeId = null,
        public ?ReturnOutcomeStatus $status = null,
        public ?string $statusRaw = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $status = self::optionalString($data, 'status');

        return new self(
            outcomeId: self::optionalInt($data, 'outcome_id'),
            status: $status !== null && $status !== '' ? ReturnOutcomeStatus::tryFrom($status) : null,
            statusRaw: $status,
        );
    }
}
