<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Dto;

use Sonnenglas\Takealot\Dto\Concerns\HydratesFromArray;

/**
 * A region where Takealot facilities are available.
 */
final readonly class EnabledRegion
{
    use HydratesFromArray;

    public function __construct(
        public ?int $id = null,
        public ?string $code = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: self::optionalInt($data, 'id'),
            code: self::optionalString($data, 'code'),
        );
    }
}
