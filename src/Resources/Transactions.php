<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Resources;

use Generator;
use Sonnenglas\Takealot\Dto\Transaction;
use Sonnenglas\Takealot\Pagination\Page;

class Transactions extends BaseResource
{
    /**
     * Fetch a single page of financial ledger transactions.
     *
     * Supported params include `transaction_type__in`, `created_at__gte`,
     * `created_at__lte` (ISO 8601), `limit`, `fields`, `expands`,
     * `include_count` and `continuation_token`.
     *
     * @param array<string, scalar|array<int, scalar>|null> $params
     *
     * @return Page<Transaction>
     */
    public function list(array $params = []): Page
    {
        $response = $this->http->get('/transactions', $params);

        $transactions = array_map(
            static fn (array $row): Transaction => Transaction::fromArray($row),
            $this->items($response),
        );

        return new Page($transactions, $this->continuationToken($response), $this->count($response));
    }

    /**
     * Lazily iterate every transaction matching the query, transparently
     * following continuation tokens across pages.
     *
     * @param array<string, scalar|array<int, scalar>|null> $params
     *
     * @return Generator<int, Transaction>
     */
    public function iterate(array $params = []): Generator
    {
        unset($params['continuation_token']);
        $token = null;

        do {
            $page = $this->list($token === null ? $params : ['continuation_token' => $token]);

            foreach ($page->items as $transaction) {
                yield $transaction;
            }

            $token = $page->continuationToken;
        } while ($token !== null);
    }
}
