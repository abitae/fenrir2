<?php

declare(strict_types=1);

namespace Open9\Cpe\Document\Gre;

use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\Decimal;

final readonly class Weight
{
    public function __construct(
        private Decimal $value,
        private string $unitCode,
    ) {
        if ($this->value->isNegative() || $this->value->equals(Decimal::zero($this->value->scale()))) {
            throw InvalidValue::because('El peso bruto debe ser mayor que cero.');
        }

        if (preg_match('/^[A-Z0-9]{1,3}$/', $this->unitCode) !== 1) {
            throw InvalidValue::because('La unidad de medida del peso debe ser un código de hasta 3 caracteres.');
        }
    }

    public function value(): Decimal
    {
        return $this->value;
    }

    public function unitCode(): string
    {
        return $this->unitCode;
    }
}
