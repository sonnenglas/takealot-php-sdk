<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Resources;

use Sonnenglas\Takealot\Dto\EnabledRegions;

class Facilities extends BaseResource
{
    /**
     * Fetch the list of regions whose facilities are enabled for the seller.
     */
    public function enabledRegions(): EnabledRegions
    {
        return EnabledRegions::fromArray($this->http->get('/facilities/get_enabled_regions'));
    }
}
