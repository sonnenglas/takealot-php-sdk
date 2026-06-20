<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Resources;

use Sonnenglas\Takealot\Dto\DisbursementInformation;

class Balances extends BaseResource
{
    /**
     * Fetch the seller's current disbursement balance information.
     */
    public function get(): DisbursementInformation
    {
        return DisbursementInformation::fromArray($this->http->get('/balances'));
    }
}
