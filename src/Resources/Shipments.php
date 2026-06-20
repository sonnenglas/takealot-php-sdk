<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Resources;

use Generator;
use Sonnenglas\Takealot\Dto\Shipment;
use Sonnenglas\Takealot\Exceptions\NotFoundException;
use Sonnenglas\Takealot\Pagination\Page;

class Shipments extends BaseResource
{
    /**
     * Fetch a single page of shipments.
     *
     * Supported params include `shipment_id`, `shipment_id__lt`,
     * `shipment_id__gt`, `shipment_id__in`, `shipment_type__in`, `shipped`,
     * `cancelled`, `order_by`, `limit`, `fields`, `expands`, `include_count`
     * and `continuation_token`.
     *
     * @param array<string, scalar|array<int, scalar>|null> $params
     *
     * @return Page<Shipment>
     */
    public function list(array $params = []): Page
    {
        $response = $this->http->get('/shipments', $params);

        $shipments = array_map(
            static fn (array $row): Shipment => Shipment::fromArray($row),
            $this->items($response),
        );

        return new Page($shipments, $this->continuationToken($response), $this->count($response));
    }

    /**
     * Lazily iterate every shipment matching the query, transparently following
     * continuation tokens across pages.
     *
     * @param array<string, scalar|array<int, scalar>|null> $params
     *
     * @return Generator<int, Shipment>
     */
    public function iterate(array $params = []): Generator
    {
        unset($params['continuation_token']);
        $token = null;

        do {
            $page = $this->list($token === null ? $params : ['continuation_token' => $token]);

            foreach ($page->items as $shipment) {
                yield $shipment;
            }

            $token = $page->continuationToken;
        } while ($token !== null);
    }

    /**
     * Fetch a single shipment by its ID, or null when it does not exist
     * (HTTP 404).
     */
    public function getById(int $shipmentId): ?Shipment
    {
        try {
            return Shipment::fromArray($this->http->get("/shipments/{$shipmentId}"));
        } catch (NotFoundException) {
            return null;
        }
    }
}
