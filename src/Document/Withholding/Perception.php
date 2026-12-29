<?php

declare(strict_types=1);

namespace Open9\Cpe\Document\Withholding;

use DateTimeImmutable;
use Open9\Cpe\Core\Contracts\ElectronicDocument;
use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\Decimal;
use Open9\Cpe\Core\ValueObject\DocumentId;
use Open9\Cpe\Document\Common\Party;

final readonly class Perception implements ElectronicDocument
{
    /** @var array<string, string> */
    private const REGIME_PERCENT = [
        '01' => '2.00',
        '02' => '1.00',
        '03' => '0.50',
    ];

    /**
     * @param list<SettlementLine> $lines
     */
    private function __construct(
        private DocumentId $id,
        private DateTimeImmutable $issueAt,
        private Party $agent,
        private Party $customer,
        private string $regimeCode,
        private Decimal $percent,
        private Decimal $totalPerceived,
        private Decimal $totalCashed,
        private array $lines,
        private ?string $exceptionalIndicator,
    ) {
    }

    /**
     * @param list<SettlementLine> $lines
     */
    public static function create(
        DocumentId $id,
        DateTimeImmutable $issueAt,
        Party $agent,
        Party $customer,
        string $regimeCode,
        Decimal $percent,
        Decimal $totalPerceived,
        Decimal $totalCashed,
        array $lines,
        ?string $exceptionalIndicator = null,
    ): self {
        if ($id->type()->code() !== '40') {
            throw InvalidValue::because('Perception solo admite el tipo 40.');
        }
        if (!isset(self::REGIME_PERCENT[$regimeCode])) {
            throw InvalidValue::because('El régimen de percepción debe pertenecer al catálogo 22.');
        }
        if ($percent->compare(Decimal::fromString(self::REGIME_PERCENT[$regimeCode], 2)) !== 0) {
            throw InvalidValue::because('El porcentaje de percepción debe coincidir con el catálogo 22 de SUN-03.');
        }
        if ($lines === []) {
            throw InvalidValue::because('La percepción requiere al menos un documento relacionado.');
        }
        if ($exceptionalIndicator !== null && $exceptionalIndicator !== '01') {
            throw InvalidValue::because('El indicador excepcional, si existe, debe ser 01.');
        }
        if ($exceptionalIndicator === '01' && count($lines) > 1) {
            throw InvalidValue::because('Con indicador excepcional 01 solo se admite un documento relacionado.');
        }
        $agentRuc = $agent->ruc();
        if ($agentRuc === null || !$agentRuc->equals($id->issuerRuc())) {
            throw InvalidValue::because('El RUC del agente debe coincidir con el DocumentId.');
        }
        if ($customer->identity()->number() === $agent->identity()->number()) {
            throw InvalidValue::because('El cliente no puede ser el mismo documento del emisor.');
        }

        return new self(
            $id,
            $issueAt,
            $agent,
            $customer,
            $regimeCode,
            $percent,
            $totalPerceived,
            $totalCashed,
            $lines,
            $exceptionalIndicator,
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
        return $this->agent;
    }

    public function agent(): Party
    {
        return $this->agent;
    }

    public function customer(): Party
    {
        return $this->customer;
    }

    public function regimeCode(): string
    {
        return $this->regimeCode;
    }

    public function percent(): Decimal
    {
        return $this->percent;
    }

    public function totalPerceived(): Decimal
    {
        return $this->totalPerceived;
    }

    public function totalCashed(): Decimal
    {
        return $this->totalCashed;
    }

    /**
     * @return list<SettlementLine>
     */
    public function lines(): array
    {
        return $this->lines;
    }

    public function exceptionalIndicator(): ?string
    {
        return $this->exceptionalIndicator;
    }
}
