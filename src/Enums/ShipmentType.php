<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Enums;

/**
 * Indicates whether a shipment (or shipment item) is for customer orders,
 * replenishment of warehouse stock, or a combination of both.
 */
enum ShipmentType: string
{
    case CustomerOrder = 'customer_order';
    case Replenishment = 'replenishment';
    case Mixed = 'mixed';
}
