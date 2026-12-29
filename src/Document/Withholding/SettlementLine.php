<?php

declare(strict_types=1);

namespace Open9\Cpe\Document\Withholding;

use DateTimeImmutable;
use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\Decimal;
use Open9\Cpe\Core\ValueObject\DocumentId;

final readonly class SettlementLine
{
    public function __construct(
        private DocumentId $relatedDocument,
        private DateTimeImmutable $relatedIssueDate,
        private Decimal $relatedTotal,
        private DateTimeImmutable $settlementDate,
        private string $settlementNumber,
        private Decimal $settlementAmount,
        private Decimal $withheldOrPerceived,
        private DateTimeImmutable $regimeDate,
        private Decimal $netAmount,
        private string $currency,
    ) {
        if (preg_match('/^[0-9]{1,9}$/', $this->settlementNumber) !== 1) {
            throw InvalidValue::because('El número de pago/cobro debe ser n..9.');
        }
        if ($this->currency !== 'PEN') {
            throw InvalidValue::because('SUN-03 exige moneda PEN en importes de retención/percepción.');
        }
    }

    public function relatedDocument(): DocumentId
    {
        return $this->relatedDocument;
    }

    public function relatedIssueDate(): DateTimeImmutable
    {
        return $this->relatedIssueDate;
    }

    public function relatedTotal(): Decimal
    {
        return $this->relatedTotal;
    }

    public function settlementDate(): DateTimeImmutable
    {
        return $this->settlementDate;
    }

    public function settlementNumber(): string
    {
        return $this->settlementNumber;
    }

    public function settlementAmount(): Decimal
    {
        return $this->settlementAmount;
    }

    public function withheldOrPerceived(): Decimal
    {
        return $this->withheldOrPerceived;
    }

    public function regimeDate(): DateTimeImmutable
    {
        return $this->regimeDate;
    }

    public function netAmount(): Decimal
    {
        return $this->netAmount;
    }

    public function currency(): string
    {
        return $this->currency;
    }
}
