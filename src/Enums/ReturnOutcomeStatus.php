<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Enums;

/**
 * The current state of a returned item in the return-processing workflow.
 *
 * A `*_stock` outcome means the unit re-enters sellable inventory; a
 * `*_removal_order` outcome means it is routed to a removal order instead.
 */
enum ReturnOutcomeStatus: string
{
    case PendingRemovalOrder = 'pending_removal_order';
    case RemovalOrder = 'removal_order';
    case PendingSellableStock = 'pending_sellable_stock';
    case SellableStock = 'sellable_stock';
}
