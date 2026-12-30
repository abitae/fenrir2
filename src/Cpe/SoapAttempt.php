<?php

declare(strict_types=1);

namespace Open9\Cpe\Cpe;

use Open9\Cpe\Archive\DocumentArchive;
use Open9\Cpe\Core\Result\FiscalOutcome;
use Open9\Cpe\Core\Result\WorkflowState;
use Open9\Cpe\Gre\CdrResult;

final readonly class SoapAttempt
{
    public function __construct(
        public DocumentArchive $archive,
        public WorkflowState $state,
        public ?string $ticket,
        public ?string $cdrZip,
        public ?CdrResult $cdr,
    ) {
    }

    public function outcome(): FiscalOutcome
    {
        return $this->cdr?->outcome() ?? FiscalOutcome::Unknown;
    }
}
