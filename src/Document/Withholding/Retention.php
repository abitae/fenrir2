<?php

declare(strict_types=1);

namespace Open9\Cpe\Document\Withholding;

use DateTimeImmutable;
use Open9\Cpe\Core\Contracts\ElectronicDocument;
use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\Decimal;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Document\Common\Party;

final readonly class Retention implements ElectronicDocument
{
    /**
     * @param list<SettlementLine> $lines
     */
    private function __construct(
        private DocumentId $id,
        private DateTimeImmutable $issueAt,
        private Party $agent,
        private Party $supplier,
        private string $regimeCode,
        private Decimal $percent,
        private Decimal $totalRetained,
        private Decimal $totalPaid,
        private array $lines,
    ) {
    }

    /**
     * @param list<SettlementLine> $lines
     */
    public static function create(
        DocumentId $id,
        DateTimeImmutable $issueAt,
        Party $agent,
        Party $supplier,
        string $regimeCode,
        Decimal $percent,
        Decimal $totalRetained,
        Decimal $totalPaid,
        array $lines,
    ): self {
        if ($id->type()->code() !== '20') {
            throw InvalidValue::because('Retention solo admite el tipo 20.');
        }
        if (!in_array($regimeCode, ['01', '02'], true)) {
            throw InvalidValue::because('El régimen de retención debe pertenecer al catálogo 23.');
        }
        $expected = $regimeCode === '01' ? '3.00' : '6.00';
        if ($percent->compare(Decimal::fromString($expected, 2)) !== 0) {
            throw InvalidValue::because('La tasa de retención debe coincidir con el catálogo 23 publicado en SUN-03.');
        }
        if ($lines === []) {
            throw InvalidValue::because('La retención requiere al menos un documento relacionado.');
        }
        $agentRuc = $agent->ruc();
        if ($agentRuc === null || !$agentRuc->equals($id->issuerRuc())) {
            throw InvalidValue::because('El RUC del agente debe coincidir con el DocumentId.');
        }
        if ($supplier->ruc() === null) {
            throw InvalidValue::because('El proveedor de una retención debe identificarse con RUC.');
        }
        if ($supplier->identity()->number() === $agent->identity()->number()) {
            throw InvalidValue::because('El proveedor no puede ser el mismo RUC del emisor.');
        }

        return new self($id, $issueAt, $agent, $supplier, $regimeCode, $percent, $totalRetained, $totalPaid, $lines);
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
        return $this->agent;
    }

    public function agent(): Party
    {
        return $this->agent;
    }

    public function supplier(): Party
    {
        return $this->supplier;
    }

    public function regimeCode(): string
    {
        return $this->regimeCode;
    }

    public function percent(): Decimal
    {
        return $this->percent;
    }

    public function totalRetained(): Decimal
    {
        return $this->totalRetained;
    }

    public function totalPaid(): Decimal
    {
        return $this->totalPaid;
    }

    /**
     * @return list<SettlementLine>
     */
    public function lines(): array
    {
        return $this->lines;
    }
}
