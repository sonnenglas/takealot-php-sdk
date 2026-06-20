<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Enums;

/**
 * The state of a purchase order in the inbound shipment lifecycle.
 */
enum PurchaseOrderState: string
{
    case Shipped = 'shipped';
    case Receiving = 'receiving';
    case PartiallyReceived = 'partially_received';
    case ReceivedFullQuantity = 'received_full_quantity';
    case ClosedPartiallyReceived = 'closed_partially_received';
    case Cancelled = 'cancelled';
    case Unloaded = 'unloaded';
}
