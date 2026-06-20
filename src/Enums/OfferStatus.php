<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Enums;

enum OfferStatus: string
{
    case Buyable = 'buyable';
    case NotBuyable = 'not_buyable';
    case DisabledBySeller = 'disabled_by_seller';
    case DisabledByTakealot = 'disabled_by_takealot';
}
