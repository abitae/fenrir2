<?php

declare(strict_types=1);

namespace Open9\Cpe\Document\Sale;

use DateTimeImmutable;
use Open9\Cpe\Core\Contracts\ElectronicDocument;
use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Document\Common\Party;
use Open9\Cpe\Tax\TaxCalculation;

/**
 * Factura 01 o boleta 03. Comparten raíz Invoice UBL 2.1 según SUN-03.
 */
final readonly class Invoice implements ElectronicDocument
{
    private function __construct(
        private DocumentId $id,
        private DateTimeImmutable $issueAt,
        private Party $supplier,
        private Party $customer,
        private TaxCalculation $calculation,
        private string $operationTypeCode,
        private ?string $note,
        private ?PaymentPlan $paymentPlan,
    ) {
    }

    public static function create(
        DocumentId $id,
        DateTimeImmutable $issueAt,
        Party $supplier,
        Party $customer,
        TaxCalculation $calculation,
        string $operationTypeCode,
        ?string $note = null,
        ?PaymentPlan $paymentPlan = null,
    ): self {
        $code = $id->type()->code();
        if ($code !== '01' && $code !== '03') {
            throw InvalidValue::because('Invoice solo admite tipos 01 o 03.');
        }

        $supplierRuc = $supplier->ruc();
        if ($supplierRuc === null || !$supplierRuc->equals($id->issuerRuc())) {
            throw InvalidValue::because('El RUC del emisor debe coincidir con el DocumentId.');
        }

        if (preg_match('/^[0-9]{4}$/', $operationTypeCode) !== 1) {
            throw InvalidValue::because('El tipo de operación debe ser an4 del catálogo 51.');
        }

        if ($paymentPlan !== null && $paymentPlan->isCredit()) {
            $pending = $paymentPlan->pendingAmount();
            if ($pending !== null && $pending->compare($calculation->payableAmount()) > 0) {
                throw InvalidValue::because(
                    'El monto neto pendiente de pago no puede superar el importe total de la venta.'
                );
            }
            foreach ($paymentPlan->installments() as $installment) {
                if ($installment->dueDate() <= $issueAt) {
                    throw InvalidValue::because(
                        'La fecha de cuota debe ser posterior a la fecha de emisión.'
                    );
                }
            }
        }

        return new self(
            $id,
            $issueAt,
            $supplier,
            $customer,
            $calculation,
            $operationTypeCode,
            $note,
            $paymentPlan,
        );
    }

    public function id(): DocumentId
    {
        return $this->id;
    }

    public function issueAt(): DateTimeImmutable
    {
        return $this->issueAt;
    }

    public function issuer(): Party
    {
        return $this->supplier;
    }

    public function supplier(): Party
    {
        return $this->supplier;
    }

    public function customer(): Party
    {
        return $this->customer;
    }

    public function calculation(): TaxCalculation
    {
        return $this->calculation;
    }

    public function operationTypeCode(): string
    {
        return $this->operationTypeCode;
    }

    public function note(): ?string
    {
        return $this->note;
    }

    public function paymentPlan(): ?PaymentPlan
    {
        return $this->paymentPlan;
    }
}
