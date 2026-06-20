<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Resources;

use Generator;
use Sonnenglas\Takealot\Dto\Sale;
use Sonnenglas\Takealot\Pagination\Page;

class Sales extends BaseResource
{
    /**
     * Fetch a single page of sales (order lines).
     *
     * Supported params include `order_id`, `order_date__gte`, `order_date__lte`
     * (YYYY-MM-DD), `stock_source_region`, `limit` (1–100, default 20),
     * `fields`, `include_count` and `continuation_token`.
     *
     * @param array<string, scalar|array<int, scalar>|null> $params
     *
     * @return Page<Sale>
     */
    public function list(array $params = []): Page
    {
        $response = $this->http->get('/sales', $params);

        $sales = array_map(
            static fn (array $row): Sale => Sale::fromArray($row),
            $this->items($response),
        );

        return new Page($sales, $this->continuationToken($response), $this->count($response));
    }

    /**
     * Lazily iterate every sale matching the query, transparently following
     * continuation tokens across pages.
     *
     * @param array<string, scalar|array<int, scalar>|null> $params
     *
     * @return Generator<int, Sale>
     */
    public function iterate(array $params = []): Generator
    {
        unset($params['continuation_token']);
        $token = null;

        do {
            $page = $this->list($token === null ? $params : ['continuation_token' => $token]);

            foreach ($page->items as $sale) {
                yield $sale;
            }

            $token = $page->continuationToken;
        } while ($token !== null);
    }
}
