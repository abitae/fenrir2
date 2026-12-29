<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Unit\Core;

use Open9\Cpe\Core\Result\Failure;
use Open9\Cpe\Core\Result\FiscalOutcome;
use Open9\Cpe\Core\Result\IssueSeverity;
use Open9\Cpe\Core\Result\OperationResult;
use Open9\Cpe\Core\Result\ProcessingStage;
use Open9\Cpe\Core\Result\ValidationIssue;
use Open9\Cpe\Core\Result\ValidationReport;
use Open9\Cpe\Core\Result\WorkflowState;
use PHPUnit\Framework\TestCase;

final class ResultTest extends TestCase
{
    public function testObservationsDoNotInvalidateReport(): void
    {
        $report = new ValidationReport([
            new ValidationIssue(
                IssueSeverity::Observation,
                '4251',
                'Atributo observado',
                '/DespatchAdvice',
                'local'
            ),
        ]);

        self::assertTrue($report->isValid());
        self::assertTrue($report->hasObservations());
    }

    public function testErrorInvalidatesReport(): void
    {
        $report = new ValidationReport([
            new ValidationIssue(
                IssueSeverity::Error,
                '1001',
                'Serie incompatible',
                'series',
                'local'
            ),
        ]);

        self::assertFalse($report->isValid());
    }

    public function testCompletedWorkflowIsNotFiscalAcceptance(): void
    {
        $result = OperationResult::ok(
            'ticket-demo',
            WorkflowState::Completed,
            FiscalOutcome::Unknown
        );

        self::assertTrue($result->isSuccess());
        self::assertSame(WorkflowState::Completed, $result->workflowState());
        self::assertSame(FiscalOutcome::Unknown, $result->fiscalOutcome());
        self::assertNotSame(FiscalOutcome::Accepted, $result->fiscalOutcome());
    }

    public function testFailureKeepsStageAndUnknownFiscalOutcome(): void
    {
        $result = OperationResult::fail(
            new Failure(ProcessingStage::Identity, 'CORE-ID', 'Serie incompatible'),
            WorkflowState::Draft
        );

        self::assertFalse($result->isSuccess());
        self::assertSame(ProcessingStage::Identity, $result->failure()?->stage);
        self::assertSame(FiscalOutcome::Unknown, $result->fiscalOutcome());
    }
}
