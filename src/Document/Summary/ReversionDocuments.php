<?php

declare(strict_types=1);

namespace Open9\Cpe\Document\Summary;

use DateTimeImmutable;
use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Document\Common\Party;

final readonly class ReversionDocuments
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
        if ($this->id->kind() !== 'RR') {
            throw InvalidValue::because('ReversionDocuments requiere identificador RR.');
        }
        if ($this->lines === []) {
            throw InvalidValue::because('La reversión requiere al menos una línea.');
        }
        if ($this->referenceDate > $this->id->issueDate()) {
            throw InvalidValue::because('La fecha del documento revertido no puede ser posterior a la comunicación.');
        }
        foreach ($this->lines as $line) {
            if (!in_array($line['type'], ['20', '40'], true)) {
                throw InvalidValue::because('La reversión SEE contribuyente admite tipos 20 y 40.');
            }
            if (strlen($line['reason']) < 3 || strlen($line['reason']) > 100) {
                throw InvalidValue::because('El motivo de reversión debe tener entre 3 y 100 caracteres.');
            }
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
