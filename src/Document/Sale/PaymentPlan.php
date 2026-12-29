<?php

declare(strict_types=1);

namespace Open9\Cpe\Document\Sale;

use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\Decimal;

/**
 * Forma de pago SUN-03: PaymentTerms ID=FormaPago, Contado o Credito + cuotas.
 */
final readonly class PaymentPlan
{
    /**
     * @param list<Installment> $installments
     */
    private function __construct(
        private string $means,
        private ?Decimal $pendingAmount,
        private array $installments,
    ) {
    }

    public static function cash(): self
    {
        return new self('Contado', null, []);
    }

    /**
     * @param list<Installment> $installments
     */
    public static function credit(Decimal $pendingAmount, array $installments): self
    {
        if ($installments === []) {
            throw InvalidValue::because('El crédito exige al menos una cuota.');
        }
        if ($pendingAmount->isNegative() || $pendingAmount->equals(Decimal::zero($pendingAmount->scale()))) {
            throw InvalidValue::because('El monto neto pendiente de pago debe ser positivo.');
        }

        $sum = Decimal::zero($pendingAmount->scale());
        $seen = [];
        foreach ($installments as $installment) {
            if (isset($seen[$installment->sequence()])) {
                throw InvalidValue::because('Las cuotas no pueden repetir identificador.');
            }
            $seen[$installment->sequence()] = true;
            $sum = $sum->add($installment->amount());
        }

        if (!$sum->equals($pendingAmount)) {
            throw InvalidValue::because('La suma de cuotas debe reconciliar el monto pendiente de pago.');
        }

        return new self('Credito', $pendingAmount, $installments);
    }

    public function means(): string
    {
        return $this->means;
    }

    public function isCredit(): bool
    {
        return $this->means === 'Credito';
    }

    public function pendingAmount(): ?Decimal
    {
        return $this->pendingAmount;
    }

    /**
     * @return list<Installment>
     */
    public function installments(): array
    {
        return $this->installments;
    }
}
