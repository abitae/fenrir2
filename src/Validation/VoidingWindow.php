<?php

declare(strict_types=1);

namespace Open9\Cpe\Validation;

use DateTimeImmutable;
use Open9\Cpe\Core\Exception\CpeException;
use Open9\Cpe\Core\ValueObject\DocumentId;

/** SEE del contribuyente. RS 048-2026, modificación del art. 14, vigencia RS 143-2026. */
final class VoidingWindow
{
    public function lastDay(DocumentId $id, DateTimeImmutable $generatedOn): DateTimeImmutable
    {
        if (!in_array($id->type()->code(), ['01', '03', '07', '08'], true)) {
            throw new CpeException('Perfil fuera del alcance de esta regla de baja.');
        }
        if ($generatedOn->format('Y-m-d') < '2027-01-01') {
            throw new CpeException('BLOCKED. Aplicar el régimen histórico de la baja.');
        }
        return $generatedOn->setTime(0, 0)->modify('+7 days');
    }

    public function contains(DocumentId $id, DateTimeImmutable $generatedOn, DateTimeImmutable $sentOn): bool
    {
        $last = $this->lastDay($id, $generatedOn);
        $day = $sentOn->setTimezone($generatedOn->getTimezone())->format('Y-m-d');
        return $day >= $generatedOn->format('Y-m-d') && $day <= $last->format('Y-m-d');
    }
}
