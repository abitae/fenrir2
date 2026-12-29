<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\Result;

enum WorkflowState: string
{
    case Draft = 'DRAFT';
    case Prepared = 'PREPARED';
    case Validated = 'VALIDATED';
    case Signed = 'SIGNED';
    case Packaged = 'PACKAGED';
    case Submitting = 'SUBMITTING';
    case TicketReceived = 'TICKET_RECEIVED';
    case Processing = 'PROCESSING';
    case ResponseReceived = 'RESPONSE_RECEIVED';
    case TransportError = 'TRANSPORT_ERROR';
    case ReconciliationRequired = 'RECONCILIATION_REQUIRED';
    case Completed = 'COMPLETED';
}
