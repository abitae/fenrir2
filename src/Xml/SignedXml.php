<?php

declare(strict_types=1);

namespace Open9\Cpe\Xml;

use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Document\Summary\SummaryId;

final readonly class SignedXml
{
    public function __construct(
        private string $bytes,
        private DocumentId|SummaryId $documentId,
        private string $rootLocalName,
        private string $profileSource,
    ) {
        if ($this->bytes === '') {
            throw InvalidValue::because('El XML firmado no puede estar vacío.');
        }
    }

    public function bytes(): string
    {
        return $this->bytes;
    }

    public function documentId(): DocumentId|SummaryId
    {
        return $this->documentId;
    }

    public function rootLocalName(): string
    {
        return $this->rootLocalName;
    }

    public function profileSource(): string
    {
        return $this->profileSource;
    }

    public function sha256Hex(): string
    {
        return hash('sha256', $this->bytes);
    }
}
