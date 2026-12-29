<?php

declare(strict_types=1);

namespace Open9\Cpe\Document\Summary;

use DateTimeImmutable;
use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Document\Common\Party;

final readonly class VoidedDocuments
{
    /**
     * @param list<array{type: string, series: string, number: string, reason: string}> $lines
     */
    public function __construct(
        private SummaryId $id,
        private DateTimeImmutable $referenceDate,
        private Party $supplier,
        private array $lines,
    ) {
        if ($this->id->kind() !== 'RA') {
            throw InvalidValue::because('VoidedDocuments requiere identificador RA.');
        }
        if ($this->lines === []) {
            throw InvalidValue::because('La comunicación de baja requiere al menos una línea.');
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
     * @return list<array{type: string, series: string, number: string, reason: string}>
     */
    public function lines(): array
    {
        return $this->lines;
    }
}
