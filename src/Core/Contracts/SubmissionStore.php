<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\Contracts;

use Open9\Cpe\Core\Result\FiscalOutcome;
use Open9\Cpe\Core\Result\WorkflowState;
use Open9\Cpe\Core\ValueObject\DocumentId;

interface SubmissionStore
{
    public function findWorkflow(DocumentId $id): ?WorkflowState;

    public function findFiscalOutcome(DocumentId $id): ?FiscalOutcome;

    public function saveWorkflow(DocumentId $id, WorkflowState $state): void;

    public function saveFiscalOutcome(DocumentId $id, FiscalOutcome $outcome): void;

    public function saveTicket(DocumentId $id, string $ticket): void;

    public function findTicket(DocumentId $id): ?string;
}
