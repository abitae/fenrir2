<?php

declare(strict_types=1);

namespace Open9\Cpe\Archive;

use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Document\Summary\SummaryId;

final readonly class DocumentArchive
{
    public function __construct(
        private DocumentId|SummaryId $documentId,
        private string $zipFileName,
        private string $xmlFileName,
        private string $zipBytes,
        private string $xmlSha256Hex,
        private ?string $profileSource = null,
    ) {
        if ($this->zipBytes === '') {
            throw InvalidValue::because('El ZIP no puede estar vacío.');
        }
    }

    public function documentId(): DocumentId|SummaryId
    {
        return $this->documentId;
    }

    public function zipFileName(): string
    {
        return $this->zipFileName;
    }

    public function xmlFileName(): string
    {
        return $this->xmlFileName;
    }

    public function zipBytes(): string
    {
        return $this->zipBytes;
    }

    public function profileSource(): ?string
    {
        return $this->profileSource;
    }

    public function xmlSha256Hex(): string
    {
        return $this->xmlSha256Hex;
    }

    public function zipSha256(HashEncoding $encoding): string
    {
        $digest = hash('sha256', $this->zipBytes, true);
        if ($encoding === HashEncoding::Hex) {
            return hash('sha256', $this->zipBytes);
        }

        return base64_encode($digest);
    }

    public function zipBase64(): string
    {
        return base64_encode($this->zipBytes);
    }
}
