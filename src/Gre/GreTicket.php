<?php

declare(strict_types=1);

namespace Open9\Cpe\Gre;

use Open9\Cpe\Core\Exception\InvalidValue;

final readonly class GreTicket
{
    public function __construct(
        private string $number,
        private string $receivedAt,
    ) {
        if (preg_match('/^[0-9a-fA-F-]{36}$/', $this->number) !== 1) {
            throw InvalidValue::because('El ticket GRE debe ser un UUID.');
        }
    }

    public function number(): string
    {
        return $this->number;
    }

    public function receivedAt(): string
    {
        return $this->receivedAt;
    }
}
