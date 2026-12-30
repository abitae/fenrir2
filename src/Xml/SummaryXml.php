<?php

declare(strict_types=1);

namespace Open9\Cpe\Xml;

use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Document\Summary\SummaryId;

final readonly class SummaryXml
{
    public function __construct(
        private string $bytes,
        private SummaryId $summaryId,
        private string $rootLocalName,
    ) {
        if ($this->bytes === '') {
            throw InvalidValue::because('El XML de resumen no puede estar vacío.');
        }
    }

    public function bytes(): string
    {
        return $this->bytes;
    }

    public function documentId(): SummaryId
    {
        return $this->summaryId;
    }

    public function summaryId(): SummaryId
    {
        return $this->summaryId;
    }

    public function rootLocalName(): string
    {
        return $this->rootLocalName;
    }
}
