<?php

declare(strict_types=1);

namespace Open9\Cpe\Document\Gre;

use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\IdentityDocument;

final readonly class Driver
{
    public function __construct(
        private DriverRole $role,
        private IdentityDocument $identity,
        private string $fullName,
        private string $licenseNumber,
    ) {
        if (trim($this->fullName) === '') {
            throw InvalidValue::because('El nombre del conductor no puede estar vacío.');
        }

        if (trim($this->licenseNumber) === '' || strlen($this->licenseNumber) > 10) {
            throw InvalidValue::because('La licencia de conducir debe tener entre 1 y 10 caracteres.');
        }
    }

    public function role(): DriverRole
    {
        return $this->role;
    }

    public function identity(): IdentityDocument
    {
        return $this->identity;
    }

    public function fullName(): string
    {
        return $this->fullName;
    }

    public function licenseNumber(): string
    {
        return $this->licenseNumber;
    }
}
