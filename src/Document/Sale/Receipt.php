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
 * Boleta 03. Comparte raíz Invoice UBL 2.1; no se obtiene cambiando el código de una factura.
 */
final readonly class Receipt implements ElectronicDocument
{
    private function __construct(private Invoice $invoice)
    {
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
        if ($id->type()->code() !== '03') {
            throw InvalidValue::because('Receipt solo admite el tipo 03.');
        }

        return new self(Invoice::create(
            $id,
            $issueAt,
            $supplier,
            $customer,
            $calculation,
            $operationTypeCode,
            $note,
            $paymentPlan,
        ));
    }

    public function invoice(): Invoice
    {
        return $this->invoice;
    }

    public function id(): DocumentId
    {
        return $this->invoice->id();
    }

    public function issueAt(): DateTimeImmutable
    {
        return $this->invoice->issueAt();
    }

    public function issuer(): Party
    {
        return $this->invoice->issuer();
    }
}
