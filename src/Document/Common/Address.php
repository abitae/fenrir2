<?php

declare(strict_types=1);

namespace Open9\Cpe\Document\Common;

use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\Ubigeo;

final readonly class Address
{
    public function __construct(
        private ?Ubigeo $ubigeo = null,
        private ?string $line = null,
    ) {
        if ($this->ubigeo === null && ($this->line === null || trim($this->line) === '')) {
            throw InvalidValue::because('La dirección requiere ubigeo, línea o ambos.');
        }

        if ($this->line !== null && trim($this->line) === '') {
            throw InvalidValue::because('La línea de dirección no puede estar vacía.');
        }
    }

    public function ubigeo(): ?Ubigeo
    {
        return $this->ubigeo;
    }

    public function line(): ?string
    {
        return $this->line;
    }
}
