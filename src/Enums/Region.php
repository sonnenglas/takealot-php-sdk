<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Enums;

/**
 * Takealot region codes. Regions represent the geographic areas where Takealot
 * operates warehouses and fulfilment centres.
 */
enum Region: string
{
    case Cpt = 'CPT';
    case Jhb = 'JHB';
    case Dbn = 'DBN';
}
