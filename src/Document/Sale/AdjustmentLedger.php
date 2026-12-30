<?php

declare(strict_types=1);

namespace Open9\Cpe\Document\Sale;

use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\Decimal;
use Open9\Cpe\Core\ValueObject\DocumentId;

/**
 * Saldo ajustable de un documento original. La nota no muta el original.
 */
final class AdjustmentLedger
{
    /** @var array<string, Decimal> */
    private array $remaining = [];

    public function registerOriginal(DocumentId $original, Decimal $payableAmount): void
    {
        if (isset($this->remaining[(string) $original]) || $payableAmount->isNegative()) {
            throw InvalidValue::because('Saldo inicial inválido o documento ya registrado.');
        }
        $this->remaining[(string) $original] = $payableAmount;
    }

    public function applyCredit(DocumentId $original, Decimal $creditAmount): Decimal
    {
        $key = (string) $original;
        if (!isset($this->remaining[$key])) {
            throw InvalidValue::because('No hay snapshot del documento original para ajustar.');
        }
        if ($creditAmount->isNegative() || $creditAmount->equals(Decimal::zero($creditAmount->scale()))) {
            throw InvalidValue::because('El ajuste de crédito debe ser positivo.');
        }
        if ($creditAmount->compare($this->remaining[$key]) > 0) {
            throw InvalidValue::because('El ajuste acumulado excede el saldo del documento original.');
        }

        $this->remaining[$key] = $this->remaining[$key]->subtract($creditAmount);

        return $this->remaining[$key];
    }

    public function remaining(DocumentId $original): Decimal
    {
        $key = (string) $original;
        if (!isset($this->remaining[$key])) {
            throw InvalidValue::because('No hay snapshot del documento original.');
        }

        return $this->remaining[$key];
    }
}
