<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Resources;

use Generator;
use Sonnenglas\Takealot\Dto\Offer;
use Sonnenglas\Takealot\Exceptions\NotFoundException;
use Sonnenglas\Takealot\Pagination\Page;

class Offers extends BaseResource
{
    /**
     * Fetch a single page of offers.
     *
     * Supported params include `offer_id__in`, `sku`, `barcode`, `status`,
     * `limit`, `fields`, `expands`, `include_count` and `continuation_token`.
     *
     * @param array<string, scalar|array<int, scalar>|null> $params
     *
     * @return Page<Offer>
     */
    public function list(array $params = []): Page
    {
        $response = $this->http->get('/offers', $params);

        $offers = array_map(
            static fn (array $row): Offer => Offer::fromArray($row),
            $this->items($response),
        );

        return new Page($offers, $this->continuationToken($response), $this->count($response));
    }

    /**
     * Lazily iterate every offer matching the query, transparently following
     * continuation tokens across pages.
     *
     * @param array<string, scalar|array<int, scalar>|null> $params
     *
     * @return Generator<int, Offer>
     */
    public function iterate(array $params = []): Generator
    {
        unset($params['continuation_token']);
        $token = null;

        do {
            $page = $this->list($token === null ? $params : ['continuation_token' => $token]);

            foreach ($page->items as $offer) {
                yield $offer;
            }

            $token = $page->continuationToken;
        } while ($token !== null);
    }

    /**
     * Fetch a single offer by its Takealot offer ID, or null when it does not
     * exist (HTTP 404).
     */
    public function getById(int $offerId): ?Offer
    {
        try {
            return Offer::fromArray($this->http->get("/offers/{$offerId}"));
        } catch (NotFoundException) {
            return null;
        }
    }

    /**
     * Fetch a single offer by its seller SKU, or null when it does not exist
     * (HTTP 404).
     */
    public function getBySku(string $sku): ?Offer
    {
        try {
            return Offer::fromArray($this->http->get('/offers/by_sku/'.rawurlencode($sku)));
        } catch (NotFoundException) {
            return null;
        }
    }

    /**
     * Fetch a single offer by its barcode, or null when it does not exist
     * (HTTP 404).
     */
    public function getByBarcode(string $barcode): ?Offer
    {
        try {
            return Offer::fromArray($this->http->get('/offers/by_barcode/'.rawurlencode($barcode)));
        } catch (NotFoundException) {
            return null;
        }
    }
}
