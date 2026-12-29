<?php

declare(strict_types=1);

namespace Open9\Cpe\Tax;

use Open9\Cpe\Core\ValueObject\Decimal;

final readonly class TaxCalculation
{
    /**
     * @param list<LineBreakdown> $lines
     */
    public function __construct(
        private array $lines,
        private Decimal $lineExtensionAmount,
        private Decimal $taxAmount,
        private Decimal $taxInclusiveAmount,
        private Decimal $payableAmount,
        private Decimal $taxedSaleAmount,
        private string $currency,
    ) {
    }

    /**
     * @return list<LineBreakdown>
     */
    public function lines(): array
    {
        return $this->lines;
    }

    public function lineExtensionAmount(): Decimal
    {
        return $this->lineExtensionAmount;
    }

    public function taxAmount(): Decimal
    {
        return $this->taxAmount;
    }

    public function taxInclusiveAmount(): Decimal
    {
        return $this->taxInclusiveAmount;
    }

    public function payableAmount(): Decimal
    {
        return $this->payableAmount;
    }

    public function taxedSaleAmount(): Decimal
    {
        return $this->taxedSaleAmount;
    }

    public function currency(): string
    {
        return $this->currency;
    }
}
