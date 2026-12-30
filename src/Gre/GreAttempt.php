<?php

declare(strict_types=1);

namespace Open9\Cpe\Gre;

use Open9\Cpe\Archive\DocumentArchive;
use Open9\Cpe\Core\Result\FiscalOutcome;
use Open9\Cpe\Core\Result\WorkflowState;

final readonly class GreAttempt
{
    public const SERVICE = 'GRE';

    public function __construct(
        public string $environment,
        public DocumentArchive $archive,
        public string $signedXml,
        public WorkflowState $state,
        public FiscalOutcome $outcome,
        public ?GreTicket $ticket,
        public ?GreTicketStatus $status,
    ) {
    }

    public function allowsTransit(): bool
    {
        return $this->state === WorkflowState::Completed && $this->status?->allowsTransit() === true;
    }

    public function nextAction(): string
    {
        return match (true) {
            $this->allowsTransit() => 'Traslado habilitado por la CDR. Revisar observaciones.',
            $this->outcome === FiscalOutcome::Rejected => 'Gestionar la corrección del rechazo.',
            $this->ticket !== null && $this->state !== WorkflowState::ReconciliationRequired
                => 'Consultar el mismo ticket.',
            default => 'Conciliar el intento sin repetir el envío.',
        };
    }
}
