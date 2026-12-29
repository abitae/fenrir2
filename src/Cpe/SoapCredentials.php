<?php

declare(strict_types=1);

namespace Open9\Cpe\Cpe;

use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\Ruc;

final readonly class SoapCredentials
{
    public function __construct(
        private Ruc $ruc,
        private string $solUser,
        private string $solPassword,
    ) {
        if ($this->solUser === '' || $this->solPassword === '') {
            throw InvalidValue::because('Las credenciales SOAP no pueden estar vacías.');
        }
    }

    public function username(): string
    {
        return $this->ruc->value() . $this->solUser;
    }

    public function password(): string
    {
        return $this->solPassword;
    }

    public function ruc(): Ruc
    {
        return $this->ruc;
    }
}
