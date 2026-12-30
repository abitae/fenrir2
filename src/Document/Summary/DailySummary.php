<?php

declare(strict_types=1);

namespace Open9\Cpe\Document\Summary;

use DateTimeImmutable;
use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Document\Common\Party;

final readonly class DailySummary
{
    /**
     * @param list<array{id: string, type: string, customerDoc: string,
     *     total: string, conditionCode?: string, currency?: string}> $lines
     */
    public function __construct(
        private SummaryId $id,
        private DateTimeImmutable $referenceDate,
        private Party $supplier,
        private array $lines,
    ) {
        if ($this->id->kind() !== 'RC') {
            throw InvalidValue::because('DailySummary requiere identificador RC.');
        }
        if ($this->lines === []) {
            throw InvalidValue::because('El resumen diario requiere al menos una línea.');
        }
        if ($this->referenceDate > $this->id->issueDate()) {
            throw InvalidValue::because('La fecha de emisión de los documentos no puede ser posterior al resumen.');
        }
    }

    public function id(): SummaryId
    {
        return $this->id;
    }

    public function referenceDate(): DateTimeImmutable
    {
        return $this->referenceDate;
    }

    public function supplier(): Party
    {
        return $this->supplier;
    }

    /**
     * @return list<array{id: string, type: string, customerDoc: string,
     *     total: string, conditionCode?: string, currency?: string}>
     */
    public function lines(): array
    {
        return $this->lines;
    }
}
