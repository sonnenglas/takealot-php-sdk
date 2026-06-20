<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Resources;

use Generator;
use Sonnenglas\Takealot\Dto\SellerReturn;
use Sonnenglas\Takealot\Exceptions\NotFoundException;
use Sonnenglas\Takealot\Pagination\Page;

class Returns extends BaseResource
{
    /**
     * Fetch a single page of seller returns.
     *
     * Supported params include `return_reason__in`, `outcome__in`,
     * `return_region__in`, `return_date__gte`, `return_date__lte`, `order_id`,
     * `return_reference_number`, `sku`, `order_by`, `limit`, `fields`,
     * `expands`, `include_count` and `continuation_token`.
     *
     * @param array<string, scalar|array<int, scalar>|null> $params
     *
     * @return Page<SellerReturn>
     */
    public function list(array $params = []): Page
    {
        $response = $this->http->get('/returns', $params);

        $returns = array_map(
            static fn (array $row): SellerReturn => SellerReturn::fromArray($row),
            $this->items($response),
        );

        return new Page($returns, $this->continuationToken($response), $this->count($response));
    }

    /**
     * Lazily iterate every seller return matching the query, transparently
     * following continuation tokens across pages.
     *
     * @param array<string, scalar|array<int, scalar>|null> $params
     *
     * @return Generator<int, SellerReturn>
     */
    public function iterate(array $params = []): Generator
    {
        unset($params['continuation_token']);
        $token = null;

        do {
            $page = $this->list($token === null ? $params : ['continuation_token' => $token]);

            foreach ($page->items as $return) {
                yield $return;
            }

            $token = $page->continuationToken;
        } while ($token !== null);
    }

    /**
     * Fetch a single seller return by its ID, or null when it does not exist
     * (HTTP 404).
     */
    public function getById(int $returnId): ?SellerReturn
    {
        try {
            return SellerReturn::fromArray($this->http->get("/returns/{$returnId}"));
        } catch (NotFoundException) {
            return null;
        }
    }
}
