<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\Storage;

use Open9\Cpe\Core\Contracts\SubmissionStore;
use Open9\Cpe\Core\Result\FiscalOutcome;
use Open9\Cpe\Core\Result\WorkflowState;
use Open9\Cpe\Core\ValueObject\DocumentId;

final class InMemorySubmissionStore implements SubmissionStore
{
    /** @var array<string, WorkflowState> */
    private array $workflow = [];

    /** @var array<string, FiscalOutcome> */
    private array $fiscal = [];

    /** @var array<string, string> */
    private array $tickets = [];

    public function findWorkflow(DocumentId $id): ?WorkflowState
    {
        return $this->workflow[(string) $id] ?? null;
    }

    public function findFiscalOutcome(DocumentId $id): ?FiscalOutcome
    {
        return $this->fiscal[(string) $id] ?? null;
    }

    public function saveWorkflow(DocumentId $id, WorkflowState $state): void
    {
        $this->workflow[(string) $id] = $state;
    }

    public function saveFiscalOutcome(DocumentId $id, FiscalOutcome $outcome): void
    {
        $this->fiscal[(string) $id] = $outcome;
    }

    public function saveTicket(DocumentId $id, string $ticket): void
    {
        $this->tickets[(string) $id] = $ticket;
    }

    public function findTicket(DocumentId $id): ?string
    {
        return $this->tickets[(string) $id] ?? null;
    }
}
