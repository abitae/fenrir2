<?php

declare(strict_types=1);

namespace Open9\Cpe\Gre;

use Open9\Cpe\Archive\DocumentArchive;
use Open9\Cpe\Core\Result\WorkflowState;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Xml\SignedXml;

interface GreJournal
{
    public function environment(): string;

    public function find(DocumentId $id): ?GreAttempt;

    /** Reserva única y durable antes del POST. */
    public function reserve(SignedXml $signed, DocumentArchive $archive): void;

    /** Actualiza estado, evidencia y auditoría en una transacción. */
    public function record(
        DocumentId $id,
        WorkflowState $state,
        ?GreTicket $ticket = null,
        ?GreTicketStatus $status = null,
    ): void;
}
