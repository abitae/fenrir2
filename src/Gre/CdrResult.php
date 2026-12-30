<?php

declare(strict_types=1);

namespace Open9\Cpe\Gre;

use Open9\Cpe\Core\Result\FiscalOutcome;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Document\Summary\SummaryId;

final readonly class CdrResult
{
    /**
     * @param list<string> $notes
     */
    public function __construct(
        private DocumentId|SummaryId $documentId,
        private string $responseCode,
        private string $description,
        private FiscalOutcome $outcome,
        private array $notes,
        private string $xmlBytes,
    ) {
    }

    public function documentId(): DocumentId|SummaryId
    {
        return $this->documentId;
    }

    public function responseCode(): string
    {
        return $this->responseCode;
    }

    public function description(): string
    {
        return $this->description;
    }

    public function outcome(): FiscalOutcome
    {
        return $this->outcome;
    }

    /**
     * @return list<string>
     */
    public function notes(): array
    {
        return $this->notes;
    }

    public function xmlBytes(): string
    {
        return $this->xmlBytes;
    }
}
