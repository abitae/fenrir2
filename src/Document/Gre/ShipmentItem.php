<?php

declare(strict_types=1);

namespace Open9\Cpe\Document\Gre;

use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\Decimal;

final readonly class ShipmentItem
{
    public function __construct(
        private int $lineId,
        private Decimal $quantity,
        private string $unitCode,
        private string $description,
        private ?string $sellerItemId = null,
        private ?string $sunatProductCode = null,
        private ?string $gtin = null,
    ) {
        if ($this->lineId < 1 || $this->lineId > 9999) {
            throw InvalidValue::because('El número de orden del ítem debe estar entre 1 y 9999.');
        }

        if (preg_match('/^[A-Z0-9]{1,3}$/', $this->unitCode) !== 1) {
            throw InvalidValue::because('La unidad de medida del bien debe ser un código de hasta 3 caracteres.');
        }

        if (trim($this->description) === '') {
            throw InvalidValue::because('La descripción del bien no puede estar vacía.');
        }
    }

    public function lineId(): int
    {
        return $this->lineId;
    }

    public function quantity(): Decimal
    {
        return $this->quantity;
    }

    public function unitCode(): string
    {
        return $this->unitCode;
    }

    public function description(): string
    {
        return $this->description;
    }

    public function sellerItemId(): ?string
    {
        return $this->sellerItemId;
    }

    public function sunatProductCode(): ?string
    {
        return $this->sunatProductCode;
    }

    public function gtin(): ?string
    {
        return $this->gtin;
    }
}
