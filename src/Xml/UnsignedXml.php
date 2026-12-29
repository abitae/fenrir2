<?php

declare(strict_types=1);

namespace Open9\Cpe\Xml;

use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\DocumentId;

final readonly class UnsignedXml
{
    public function __construct(
        private string $bytes,
        private DocumentId $documentId,
        private string $rootLocalName,
    ) {
        if ($this->bytes === '') {
            throw InvalidValue::because('El XML sin firmar no puede estar vacío.');
        }
    }

    public function bytes(): string
    {
        return $this->bytes;
    }

    public function documentId(): DocumentId
    {
        return $this->documentId;
    }

    public function rootLocalName(): string
    {
        return $this->rootLocalName;
    }

    public function sha256Hex(): string
    {
        return hash('sha256', $this->bytes);
    }
}
