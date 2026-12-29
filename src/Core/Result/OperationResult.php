<?php

declare(strict_types=1);

namespace Open9\Cpe\Core\Result;

use Open9\Cpe\Core\Exception\CpeException;

/**
 * @template T
 */
final readonly class OperationResult
{
    /**
     * @param Success<T>|null $success
     */
    private function __construct(
        private ?Success $success,
        private ?Failure $failure,
        private WorkflowState $workflowState,
        private FiscalOutcome $fiscalOutcome,
    ) {
    }

    /**
     * @template TValue
     * @param TValue $payload
     * @return self<TValue>
     */
    public static function ok(
        mixed $payload,
        WorkflowState $workflowState = WorkflowState::Completed,
        FiscalOutcome $fiscalOutcome = FiscalOutcome::Unknown,
    ): self {
        return new self(new Success($payload), null, $workflowState, $fiscalOutcome);
    }

    /**
     * @return self<never>
     */
    public static function fail(
        Failure $failure,
        WorkflowState $workflowState = WorkflowState::Prepared,
        FiscalOutcome $fiscalOutcome = FiscalOutcome::Unknown,
    ): self {
        return new self(null, $failure, $workflowState, $fiscalOutcome);
    }

    public function isSuccess(): bool
    {
        return $this->success !== null;
    }

    /**
     * @return T
     */
    public function payload(): mixed
    {
        if ($this->success === null) {
            throw new CpeException('El resultado no contiene payload de éxito.');
        }

        return $this->success->payload();
    }

    public function failure(): ?Failure
    {
        return $this->failure;
    }

    public function workflowState(): WorkflowState
    {
        return $this->workflowState;
    }

    public function fiscalOutcome(): FiscalOutcome
    {
        return $this->fiscalOutcome;
    }
}
