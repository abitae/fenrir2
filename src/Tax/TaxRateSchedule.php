<?php

declare(strict_types=1);

namespace Open9\Cpe\Tax;

use DateTimeImmutable;
use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Core\ValueObject\Decimal;

/**
 * Tasas versionadas aportadas por el integrador o por un parámetro oficial ingerido.
 * SUN-03 parámetro 012: la tasa IGV depende de la fecha; no se hardcodea 18%.
 */
final readonly class TaxRateSchedule
{
    /**
     * @param list<array{taxCode: string, rate: Decimal, effectiveFrom: DateTimeImmutable, source: string}> $rates
     */
    public function __construct(private array $rates)
    {
        if ($this->rates === []) {
            throw InvalidValue::because('El calendario de tasas no puede estar vacío.');
        }
    }

    public function rateFor(string $taxCode, DateTimeImmutable $issueDate): Decimal
    {
        $selected = null;
        foreach ($this->rates as $rate) {
            if ($rate['taxCode'] !== $taxCode) {
                continue;
            }
            if ($rate['effectiveFrom'] > $issueDate) {
                continue;
            }
            if ($selected === null || $rate['effectiveFrom'] >= $selected['effectiveFrom']) {
                $selected = $rate;
            }
        }

        if ($selected === null) {
            throw InvalidValue::because(
                'No hay tasa vigente para el tributo ' . $taxCode . ' en la fecha de emisión.'
            );
        }

        return $selected['rate'];
    }
}
