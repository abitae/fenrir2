<?php

declare(strict_types=1);

namespace Open9\Cpe\Tests\Unit\Core;

use Open9\Cpe\Core\Result\FiscalOutcome;
use Open9\Cpe\Core\Result\WorkflowState;
use Open9\Cpe\Core\Storage\FileSubmissionStore;
use Open9\Cpe\Core\ValueObject\DocumentId;
use PHPUnit\Framework\TestCase;

final class FileSubmissionStoreTest extends TestCase
{
    public function testPersistsWorkflowOutcomeAndTicketAcrossInstances(): void
    {
        $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'open9-store-' . bin2hex(random_bytes(8));
        $id = DocumentId::fromParts('20100000001', '31', 'V001', 1);

        try {
            $first = new FileSubmissionStore($directory);
            $first->saveWorkflow($id, WorkflowState::TicketReceived);
            $first->saveFiscalOutcome($id, FiscalOutcome::Unknown);
            $first->saveTicket($id, 'TICKET-1');

            $second = new FileSubmissionStore($directory);
            self::assertSame(WorkflowState::TicketReceived, $second->findWorkflow($id));
            self::assertSame(FiscalOutcome::Unknown, $second->findFiscalOutcome($id));
            self::assertSame('TICKET-1', $second->findTicket($id));
            $file = $directory . DIRECTORY_SEPARATOR . 'submissions.json';
            $backup = file_get_contents($file);
            self::assertNotFalse($backup);
            foreach (['', '{', '{}', '{"tickets":[],"workflow":{"x":"BAD"},"fiscal":[]}'] as $invalid) {
                file_put_contents($file, $invalid);
                try {
                    $second->saveWorkflow($id, WorkflowState::Completed);
                    self::fail('El store corrupto se sobrescribió.');
                } catch (\Open9\Cpe\Core\Exception\CpeException) {
                    self::assertSame($invalid, file_get_contents($file));
                }
            }
            file_put_contents($file, $backup);
            self::assertSame('TICKET-1', $first->findTicket($id));
        } finally {
            $file = $directory . DIRECTORY_SEPARATOR . 'submissions.json';
            if (is_file($file)) {
                unlink($file);
            }
            if (is_file($file . '.lock')) {
                unlink($file . '.lock');
            }
            if (is_dir($directory)) {
                rmdir($directory);
            }
        }
    }
}
