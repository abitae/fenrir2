<?php

declare(strict_types=1);

namespace Open9\Cpe\Document\Sale;

use DateTimeImmutable;
use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\Decimal;

final readonly class Installment
{
    public function __construct(
        private int $sequence,
        private Decimal $amount,
        private DateTimeImmutable $dueDate,
    ) {
        if ($this->sequence < 1 || $this->sequence > 999) {
            throw InvalidValue::because('La cuota debe numerarse entre 1 y 999 (CuotaNNN).');
        }
        if ($this->amount->isNegative() || $this->amount->equals(Decimal::zero($this->amount->scale()))) {
            throw InvalidValue::because('El monto de la cuota debe ser positivo.');
        }
    }

    public function sequence(): int
    {
        return $this->sequence;
    }

    public function identifier(): string
    {
        return sprintf('Cuota%03d', $this->sequence);
    }

    public function amount(): Decimal
    {
        return $this->amount;
    }

    public function dueDate(): DateTimeImmutable
    {
        return $this->dueDate;
    }
}
