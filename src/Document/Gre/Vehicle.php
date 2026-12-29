<?php

declare(strict_types=1);

namespace Open9\Cpe\Document\Gre;

use Open9\Cpe\Core\Exception\InvalidValue;

final readonly class Vehicle
{
    public function __construct(
        private string $plate,
        private ?string $circulationCard = null,
        private ?string $authorizationNumber = null,
        private ?string $authorizationIssuerCode = null,
    ) {
        if (preg_match('/^[A-Z0-9]{1,8}$/', $this->plate) !== 1) {
            throw InvalidValue::because('La placa debe ser alfanumérica de hasta 8 caracteres en mayúsculas.');
        }
    }

    public function plate(): string
    {
        return $this->plate;
    }

    public function circulationCard(): ?string
    {
        return $this->circulationCard;
    }

    public function authorizationNumber(): ?string
    {
        return $this->authorizationNumber;
    }

    public function authorizationIssuerCode(): ?string
    {
        return $this->authorizationIssuerCode;
    }
}
