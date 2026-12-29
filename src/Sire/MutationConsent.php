<?php

declare(strict_types=1);

namespace Open9\Cpe\Sire;

use Open9\Cpe\Core\Exception\InvalidValue;

final readonly class MutationConsent
{
    public function __construct(
        private bool $approved,
        private string $reason,
    ) {
        if ($this->approved && trim($this->reason) === '') {
            throw InvalidValue::because('Una mutación SIRE aprobada requiere motivo explícito.');
        }
    }

    public function approved(): bool
    {
        return $this->approved;
    }

    public function reason(): string
    {
        return $this->reason;
    }
}
