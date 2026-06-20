<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Pagination;

/**
 * A single page of a paginated collection response.
 *
 * @template T
 */
final readonly class Page
{
    /**
     * @param list<T> $items The items on this page.
     * @param string|null $continuationToken Token for the next page, or null when
     *                                       this is the last page.
     * @param int|null $count Total number of items matching the query.
     *                        Only present when `include_count=true`
     *                        was requested and no continuation token
     *                        was supplied.
     */
    public function __construct(
        public array $items,
        public ?string $continuationToken = null,
        public ?int $count = null,
    ) {
    }

    public function hasMore(): bool
    {
        return $this->continuationToken !== null;
    }
}
