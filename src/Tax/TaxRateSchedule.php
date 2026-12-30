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
     * @param list<array{taxCode: string, rate: Decimal, effectiveFrom: DateTimeImmutable, source: string,
     *     effectiveUntil?: DateTimeImmutable}> $rates
     */
    public function __construct(private array $rates)
    {
        $seen = [];
        foreach ($rates as $rate) {
            $key = $rate['taxCode'] . '|' . $rate['effectiveFrom']->format('Y-m-d');
            if (
                trim($rate['source']) === '' || isset($seen[$key]) || $rate['rate']->isNegative()
                || (isset($rate['effectiveUntil']) && $rate['effectiveUntil'] < $rate['effectiveFrom'])
            ) {
                throw InvalidValue::because('Tasa sin fuente, repetida o con vigencia inválida.');
            }
            $seen[$key] = true;
        }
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

        if (
            $selected === null
            || (isset($selected['effectiveUntil'])
                && $issueDate->format('Y-m-d') > $selected['effectiveUntil']->format('Y-m-d'))
        ) {
            throw InvalidValue::because(
                'No hay tasa vigente para el tributo ' . $taxCode . ' en la fecha de emisión.'
            );
        }

        return $selected['rate'];
    }
}
