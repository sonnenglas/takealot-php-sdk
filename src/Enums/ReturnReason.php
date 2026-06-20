<?php

declare(strict_types=1);

namespace Sonnenglas\Takealot\Enums;

/**
 * The reason a customer gave for returning an item.
 */
enum ReturnReason: string
{
    case ChangedMyMind = 'changed_my_mind';
    case CustomerCancellation = 'customer_cancellation';
    case DefectiveOrDamaged = 'defective_or_damaged';
    case Exception = 'exception';
    case ExchangeForADifferentSizeColour = 'exchange_for_a_different_size_colour';
    case FailedDelivery = 'failed_delivery';
    case NotWhatIOrdered = 'not_what_i_ordered';
}
