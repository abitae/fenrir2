<?php

declare(strict_types=1);

namespace Open9\Cpe\Tax;

use DateTimeImmutable;
use Open9\Cpe\Core\ValueObject\RoundingMode;

final readonly class TaxContext
{
    public function __construct(
        private DateTimeImmutable $issueDate,
        private string $currency,
        private TaxRateSchedule $rates,
        private int $amountScale,
        private RoundingMode $roundingMode,
        private string $operationTypeCode,
    ) {
    }

    public function issueDate(): DateTimeImmutable
    {
        return $this->issueDate;
    }

    public function currency(): string
    {
        return $this->currency;
    }

    public function rates(): TaxRateSchedule
    {
        return $this->rates;
    }

    public function amountScale(): int
    {
        return $this->amountScale;
    }

    public function roundingMode(): RoundingMode
    {
        return $this->roundingMode;
    }

    public function operationTypeCode(): string
    {
        return $this->operationTypeCode;
    }
}
