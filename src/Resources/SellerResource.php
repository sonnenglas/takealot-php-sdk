<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Resources;

use Sonnenglas\Takealot\Dto\Seller;

class SellerResource extends BaseResource
{
    /**
     * Fetch the authenticated seller's account information.
     *
     * Supported params are `fields` and `expands`.
     *
     * @param array<string, scalar|array<int, scalar>|null> $params
     */
    public function get(array $params = []): Seller
    {
        return Seller::fromArray($this->http->get('/seller', $params));
    }
}
