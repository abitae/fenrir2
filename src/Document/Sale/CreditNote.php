<?php

declare(strict_types=1);

namespace Open9\Cpe\Document\Sale;

use DateTimeImmutable;
use Open9\Cpe\Core\Contracts\ElectronicDocument;
use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Document\Common\Party;
use Open9\Cpe\Tax\TaxCalculation;

final readonly class CreditNote implements ElectronicDocument
{
    /** @var list<string> */
    private const REASONS = ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '12', '13'];

    private function __construct(
        private DocumentId $id,
        private DateTimeImmutable $issueAt,
        private Party $supplier,
        private Party $customer,
        private DocumentId $modifiedDocument,
        private string $reasonCode,
        private string $reasonDescription,
        private TaxCalculation $calculation,
    ) {
    }

    public static function create(
        DocumentId $id,
        DateTimeImmutable $issueAt,
        Party $supplier,
        Party $customer,
        DocumentId $modifiedDocument,
        string $reasonCode,
        string $reasonDescription,
        TaxCalculation $calculation,
    ): self {
        if ($id->type()->code() !== '07') {
            throw InvalidValue::because('CreditNote solo admite el tipo 07.');
        }
        if (!in_array($reasonCode, self::REASONS, true)) {
            throw InvalidValue::because('El motivo de nota de crédito no está en el catálogo 09.');
        }
        if (trim($reasonDescription) === '') {
            throw InvalidValue::because('La descripción del motivo no puede estar vacía.');
        }

        if (
            !$id->issuerRuc()->equals($modifiedDocument->issuerRuc())
            || !$supplier->ruc()?->equals($id->issuerRuc())
            || $id->equals($modifiedDocument)
        ) {
            throw InvalidValue::because('La nota requiere otro documento del mismo emisor.');
        }

        return new self(
            $id,
            $issueAt,
            $supplier,
            $customer,
            $modifiedDocument,
            $reasonCode,
            $reasonDescription,
            $calculation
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

    public function modifiedDocument(): DocumentId
    {
        return $this->modifiedDocument;
    }

    public function reasonCode(): string
    {
        return $this->reasonCode;
    }

    public function reasonDescription(): string
    {
        return $this->reasonDescription;
    }

    public function calculation(): TaxCalculation
    {
        return $this->calculation;
    }
}
