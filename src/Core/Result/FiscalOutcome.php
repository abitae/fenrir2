<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\Result;

/**
 * Resultado tributario independiente del workflow local.
 * COMPLETED no implica ACCEPTED.
 */
enum FiscalOutcome: string
{
    case NotSubmitted = 'NOT_SUBMITTED';
    case Pending = 'PENDING';
    case Unknown = 'UNKNOWN';
    case Accepted = 'ACCEPTED';
    case AcceptedWithObservations = 'ACCEPTED_WITH_OBSERVATIONS';
    case Rejected = 'REJECTED';
    case CancelledConfirmed = 'CANCELLED_CONFIRMED';
}
