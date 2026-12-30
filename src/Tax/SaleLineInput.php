<?php

declare(strict_types=1);

namespace Open9\Cpe\Tax;

use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\Decimal;

final readonly class SaleLineInput
{
    public function __construct(
        private int $lineId,
        private string $description,
        private Decimal $quantity,
        private string $unitCode,
        private Decimal $unitValue,
        private string $affectionCode,
        private ?Decimal $discount = null,
        private bool $priceIncludesTax = false,
    ) {
        if ($this->lineId < 1) {
            throw InvalidValue::because('El número de línea debe ser positivo.');
        }
        if (trim($this->description) === '') {
            throw InvalidValue::because('La descripción de la línea no puede estar vacía.');
        }
        if (trim($this->unitCode) === '') {
            throw InvalidValue::because('La unidad de medida no puede estar vacía.');
        }
        if ($this->quantity->compare(Decimal::zero($this->quantity->scale())) <= 0) {
            throw InvalidValue::because('La cantidad debe ser positiva.');
        }
        if ($this->unitValue->isNegative()) {
            throw InvalidValue::because('El valor unitario no puede ser negativo.');
        }
        if ($this->discount !== null && $this->discount->isNegative()) {
            throw InvalidValue::because('El descuento de línea no puede ser negativo.');
        }
    }

    public function lineId(): int
    {
        return $this->lineId;
    }

    public function description(): string
    {
        return $this->description;
    }

    public function quantity(): Decimal
    {
        return $this->quantity;
    }

    public function unitCode(): string
    {
        return $this->unitCode;
    }

    public function unitValue(): Decimal
    {
        return $this->unitValue;
    }

    public function affectionCode(): string
    {
        return $this->affectionCode;
    }

    public function discount(): ?Decimal
    {
        return $this->discount;
    }

    public function priceIncludesTax(): bool
    {
        return $this->priceIncludesTax;
    }
}
