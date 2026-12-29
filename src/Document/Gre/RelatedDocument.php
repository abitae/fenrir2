<?php

declare(strict_types=1);

namespace Open9\Cpe\Document\Gre;

use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\Ruc;

final readonly class RelatedDocument
{
    public function __construct(
        private string $typeCode,
        private string $number,
        private ?Ruc $issuerRuc = null,
        private ?string $description = null,
    ) {
        if (preg_match('/^[0-9]{2}$/', $this->typeCode) !== 1) {
            throw InvalidValue::because('El código de documento relacionado debe ser an2 del catálogo 61.');
        }

        if (trim($this->number) === '') {
            throw InvalidValue::because('El número de documento relacionado no puede estar vacío.');
        }
    }

    public function typeCode(): string
    {
        return $this->typeCode;
    }

    public function number(): string
    {
        return $this->number;
    }

    public function issuerRuc(): ?Ruc
    {
        return $this->issuerRuc;
    }

    public function description(): ?string
    {
        return $this->description;
    }
}
