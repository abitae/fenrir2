<?php

declare(strict_types=1);

namespace Open9\Cpe\Tax;

use Open9\Cpe\Core\ValueObject\Decimal;

final readonly class LineBreakdown
{
    public function __construct(
        private int $lineId,
        private string $affectionCode,
        private string $taxCode,
        private string $taxName,
        private string $taxTypeCode,
        private Decimal $quantity,
        private string $unitCode,
        private string $description,
        private Decimal $unitValue,
        private Decimal $lineExtension,
        private Decimal $taxableAmount,
        private Decimal $taxAmount,
        private Decimal $taxRate,
        private Decimal $salePrice,
        private bool $payable,
        private ?Decimal $unitSalePrice = null,
    ) {
    }

    public function lineId(): int
    {
        return $this->lineId;
    }

    public function affectionCode(): string
    {
        return $this->affectionCode;
    }

    public function taxCode(): string
    {
        return $this->taxCode;
    }

    public function taxName(): string
    {
        return $this->taxName;
    }

    public function taxTypeCode(): string
    {
        return $this->taxTypeCode;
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

    public function unitValue(): Decimal
    {
        return $this->unitValue;
    }

    public function lineExtension(): Decimal
    {
        return $this->lineExtension;
    }

    public function taxableAmount(): Decimal
    {
        return $this->taxableAmount;
    }

    public function taxAmount(): Decimal
    {
        return $this->taxAmount;
    }

    public function taxRate(): Decimal
    {
        return $this->taxRate;
    }

    public function unitSalePrice(): Decimal
    {
        return $this->unitSalePrice ?? $this->unitValue;
    }

    public function lineTotal(): Decimal
    {
        return $this->salePrice;
    }

    /** Total de la línea. Conservado por compatibilidad. */
    public function salePrice(): Decimal
    {
        return $this->salePrice;
    }

    public function payable(): bool
    {
        return $this->payable;
    }
}
