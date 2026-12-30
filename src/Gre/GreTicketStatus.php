<?php

declare(strict_types=1);

namespace Open9\Cpe\Gre;

use Open9\Cpe\Core\Result\FiscalOutcome;
use Open9\Cpe\Core\Result\WorkflowState;

final readonly class GreTicketStatus
{
    public function __construct(
        private string $responseCode,
        private WorkflowState $workflowState,
        private FiscalOutcome $fiscalOutcome,
        private ?CdrResult $cdr,
        private ?string $errorCode,
        private ?string $errorMessage,
        public ?string $cdrZip = null,
        public ?string $quarantinedZip = null,
    ) {
    }

    public function allowsTransit(): bool
    {
        return $this->responseCode === '0'
            && $this->workflowState === WorkflowState::Completed
            && $this->cdr?->outcome() === $this->fiscalOutcome
            && in_array($this->fiscalOutcome, [FiscalOutcome::Accepted, FiscalOutcome::AcceptedWithObservations], true);
    }

    public function responseCode(): string
    {
        return $this->responseCode;
    }

    public function workflowState(): WorkflowState
    {
        return $this->workflowState;
    }

    public function fiscalOutcome(): FiscalOutcome
    {
        return $this->fiscalOutcome;
    }

    public function cdr(): ?CdrResult
    {
        return $this->cdr;
    }

    public function errorCode(): ?string
    {
        return $this->errorCode;
    }

    public function errorMessage(): ?string
    {
        return $this->errorMessage;
    }
}
